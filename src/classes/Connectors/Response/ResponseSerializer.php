<?php
/**
 * @package Connectors
 * @subpackage Response
 * @see \Connectors\Response\ResponseSerializer
 */

declare(strict_types=1);

namespace Connectors\Response;

use Application\Application;
use AppUtils\ArrayDataCollection;
use AppUtils\ConvertHelper;
use Connectors\Request\BaseRequest;
use HTTP_Request2_Response;
use Mistralys\AppFramework\Helpers\JSONUnserializer;

/**
 * Utility class that handles serializing and unserializing
 * a connector response instance.
 *
 * @package Connectors
 * @subpackage Response
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ResponseSerializer
{
    public const string KEY_STATUS_CODE = 'statusCode';
    public const string KEY_STATUS_MESSAGE = 'statusMessage';
    public const string KEY_BODY = 'body';
    public const string KEY_REQUEST = 'request';
    public const string KEY_HEADERS = 'headers';

    public static function serialize(ConnectorResponse $response) : string
    {
        return ConvertHelper::var2json(array(
            self::KEY_STATUS_CODE => $response->getStatusCode(),
            self::KEY_STATUS_MESSAGE => $response->getStatusMessage(),
            self::KEY_BODY => $response->getRawJSON(),
            self::KEY_HEADERS => $response->getResult()->getHeader(),
            self::KEY_REQUEST => $response->getRequest()->serialize()
        ));
    }

    /**
     * Restores a response from its serialized form.
     *
     * @param string $serialized
     * @param BaseRequest|null $request When given, the response is bound to
     *        this request instead of the one rebuilt from the stored
     *        `KEY_REQUEST` payload, which is then ignored. The status is
     *        validated against this request's current policy (including
     *        any subclass `$codesByMethod`), which a rebuilt plain request
     *        cannot reproduce. Without it, the request is rebuilt from the payload.
     * @return ConnectorResponse|null Null if the data is corrupt.
     */
    public static function unserialize(string $serialized, ?BaseRequest $request = null) : ?ConnectorResponse
    {
        $unserialized = JSONUnserializer::create($serialized, 'Unserialize cached connector response data', false)->getData();

        if($unserialized === null)
        {
            return null;
        }

        $data = ArrayDataCollection::create($unserialized);

        $request ??= BaseRequest::unserialize($data->getString(self::KEY_REQUEST));
        if($request === null)
        {
            return null;
        }

        $logPrefix = $request->getLogIdentifier().' | Response | ';

        Application::log(sprintf(
            '%sCreating from serialized data. Status: [%s %s]. URL: [%s].',
            $logPrefix,
            $data->getInt(self::KEY_STATUS_CODE),
            $data->getString(self::KEY_STATUS_MESSAGE),
            $request->getRequestURL()
        ));

        $response = new HTTP_Request2_Response(
            sprintf(
                'HTTP/1.0 %s %s',
                $data->getInt(self::KEY_STATUS_CODE),
                $data->getString(self::KEY_STATUS_MESSAGE)
            ),
            false,
            $request->getRequestURL()
        );

        // Use the original response's body - the response object
        // will interpret it just like it did the original response.
        // Legacy entries have no headers stored. Header names are stored
        // lowercased by HTTP_Request2, and values are already joined.
        foreach($data->getArray(self::KEY_HEADERS) as $name => $value)
        {
            if(is_string($name) && is_scalar($value)) {
                $response->parseHeaderLine($name.': '.$value);
            }
        }

        $response->parseHeaderLine('');

        $response->appendBody($data->getString(self::KEY_BODY));

        return new ConnectorResponse($request, $response);
    }
}
