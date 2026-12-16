<?php
/**
 * @package Connectors
 * @see \Connectors\Request\RequestSerializer
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application\AppFactory;
use Application\Exception\UnexpectedInstanceException;
use Application_Exception;
use AppUtils\ArrayDataCollection;
use AppUtils\ConvertHelper\JSONConverter;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException;
use Connectors\Connector\ConnectorException;
use Connectors\Connectors;
use Mistralys\AppFramework\Helpers\JSONUnserializer;

/**
 * Utility class that handles serializing and unserializing
 * a connector request instance.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class RequestSerializer
{
    public const int ERROR_UNKNOWN_REQUEST_TYPE = 124101;

    public const string KEY_CONNECTOR_ID = 'connectorID';
    public const string KEY_URL = 'url';
    public const string KEY_ID = 'id';
    public const string KEY_POST_DATA = 'postData';
    public const string KEY_GET_DATA = 'getData';
    public const string KEY_HEADERS = 'headers';
    public const string KEY_TIMEOUT = 'timeout';
    public const string KEY_HTTP_METHOD = 'HTTPMethod';
    public const string REQUEST_TYPE_URL = 'URL';
    public const string KEY_REQUEST_TYPE = 'requestType';
    public const string REQUEST_TYPE_METHOD = 'Method';
    public const string KEY_BODY = 'body';

    /**
     * Base64-encoded body, as bodies can hold arbitrary bytes that
     * JSON cannot represent. {@see self::KEY_BODY} is only read for
     * legacy payloads that stored the body as plain text.
     */
    public const string KEY_BODY_ENCODED = 'bodyEncoded';
    public const string KEY_EXPECTED_CODES = 'expectedCodes';
    public const string KEY_METHOD_NAME = 'methodName';
    public const string KEY_METHOD_VAR = 'methodVar';
    public const string KEY_TLS_VERIFY = 'tlsVerify';
    public const string KEY_TLS_CA_FILE = 'tlsCAFile';

    /**
     * @param BaseRequest $request
     * @return string
     *
     * @throws ConnectorException
     * @throws JSONConverterException
     */
    public static function serialize(BaseRequest $request) : string
    {
        $data = array(
            self::KEY_REQUEST_TYPE => self::resolveRequestType($request),
            self::KEY_CONNECTOR_ID => $request->getConnector()->getID(),
            self::KEY_URL => $request->getBaseURL(),
            self::KEY_ID => $request->getID(),
            self::KEY_POST_DATA => $request->getPostData(),
            self::KEY_GET_DATA => $request->getGetData(),
            self::KEY_HEADERS => $request->getHeaders(),
            self::KEY_TIMEOUT => $request->getTimeout(),
            self::KEY_HTTP_METHOD => $request->getHTTPMethod(),
            self::KEY_BODY_ENCODED => base64_encode($request->getConfiguredBody()),
            // Only the explicit per-request override is persisted, never the
            // resolved effective list: baking the method/registry defaults in
            // force at serialization time would freeze them into the cache,
            // ignoring any later change to those defaults on restore.
            self::KEY_EXPECTED_CODES => $request->getExpectedResponseCodesOverride() ?? array(),
            // Same reasoning as the expected codes: only the overrides.
            self::KEY_TLS_VERIFY => $request->getTLSSettings()->getVerifyOverride(),
            self::KEY_TLS_CA_FILE => $request->getTLSSettings()->getCAFileOverride()
        );

        if($request instanceof MethodRequest)
        {
            $data[self::KEY_METHOD_NAME] = $request->getMethod();
            $data[self::KEY_METHOD_VAR] = $request->getMethodVar();
        }

        return JSONConverter::var2json($data);
    }

    private static function restoreBody(ArrayDataCollection $data) : string
    {
        if($data->keyExists(self::KEY_BODY_ENCODED))
        {
            $decoded = base64_decode($data->getString(self::KEY_BODY_ENCODED), true);

            if($decoded !== false) {
                return $decoded;
            }
        }

        // Legacy payloads stored the body as plain text.
        return $data->getString(self::KEY_BODY);
    }

    public static function resolveRequestType(BaseRequest $request) : string
    {
        if($request instanceof URLRequest)
        {
            return self::REQUEST_TYPE_URL;
        }

        if($request instanceof MethodRequest)
        {
            return self::REQUEST_TYPE_METHOD;
        }

        throw new ConnectorException(
            $request->getConnector(),
            'Unknown request type.',
            sprintf(
                'The request type of class [%s] is unknown.',
                get_class($request)
            ),
            self::ERROR_UNKNOWN_REQUEST_TYPE
        );
    }

    /**
     * @param string $json
     * @return BaseRequest|NULL
     *
     * @throws JSONConverterException
     * @throws UnexpectedInstanceException
     * @throws Application_Exception
     * @throws ConnectorException
     */
    public static function unserialize(string $json) : ?BaseRequest
    {
        $unserialized = JSONUnserializer::create($json, 'Unserialize cached connector request data.', false)->getData();

        if($unserialized === null)
        {
            return null;
        }

        $data = ArrayDataCollection::create($unserialized);

        $connectorID = $data->getString(self::KEY_CONNECTOR_ID);

        if(!Connectors::connectorExists($connectorID))
        {
            AppFactory::createLogger()->logError(
                'Cannot use connector cache, the connector [%s] specified in the cache data does not exist.',
                $connectorID
            );

            return null;
        }

        $connector = Connectors::createConnector($connectorID);

        $type = $data->getString(self::KEY_REQUEST_TYPE);

        // Old requests did not have the type stored.
        if(empty($type))
        {
            return null;
        }

        if($type === self::REQUEST_TYPE_METHOD)
        {
            // Older payloads were created before the API method name was
            // persisted, and had the HTTP method (e.g. "POST") passed as
            // the constructor's method-name argument instead - always the
            // wrong value. Rather than restoring a request that silently
            // calls the wrong API method, the cache entry is discarded,
            // the same as the missing-type branch above.
            if(!$data->keyExists(self::KEY_METHOD_NAME))
            {
                AppFactory::createLogger()->logError(
                    'Cannot use connector cache, the cached method request data for connector [%s] has no API method name stored (pre-upgrade cache entry).',
                    $connectorID
                );

                return null;
            }

            $request = new MethodRequest(
                $connector,
                $data->getString(self::KEY_URL),
                $data->getString(self::KEY_METHOD_NAME),
                $data->getArray(self::KEY_POST_DATA),
                $data->getArray(self::KEY_GET_DATA),
                $data->getString(self::KEY_ID)
            );

            $request->setMethodVar($data->getString(self::KEY_METHOD_VAR) ?: 'method');
        }
        else if($type === self::REQUEST_TYPE_URL)
        {
            $request = new URLRequest(
                $connector,
                $data->getString(self::KEY_URL),
                $data->getArray(self::KEY_POST_DATA),
                $data->getArray(self::KEY_GET_DATA),
                $data->getString(self::KEY_ID)
            );
        }
        else
        {
            throw new ConnectorException(
                $connector,
                'Unknown request type.',
                sprintf(
                    'The request type [%s] is unknown.',
                    $type
                ),
                self::ERROR_UNKNOWN_REQUEST_TYPE
            );
        }

        $headers = $data->getArray(self::KEY_HEADERS);

        foreach ($headers as $name => $value)
        {
            $request->setHeader($name, $value);
        }

        $request->setTimeout($data->getInt(self::KEY_TIMEOUT));
        $request->setHTTPMethod($data->getString(self::KEY_HTTP_METHOD));
        $request->setBody(self::restoreBody($data));

        $expectedCodes = array_map('intval', $data->getArray(self::KEY_EXPECTED_CODES));

        if(!empty($expectedCodes))
        {
            $request->setExpectedResponseCodes(...$expectedCodes);
        }

        // Absent keys (legacy payloads) restore as null overrides.
        $tls = TLSSettings::fromArray(array(
            TLSSettings::KEY_VERIFY => $data->getKey(self::KEY_TLS_VERIFY),
            TLSSettings::KEY_CA_FILE => $data->getKey(self::KEY_TLS_CA_FILE)
        ));

        $verify = $tls->getVerifyOverride();
        if($verify !== null) {
            $request->setTLSVerification($verify);
        }

        $caFile = $tls->getCAFileOverride();
        if($caFile !== null) {
            $request->setTLSCAFile($caFile);
        }

        return $request;
    }
}
