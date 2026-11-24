<?php
/**
 * File containing the {@see \Connectors\Request\HTTPMethod} class.
 *
 * @package Connectors
 * @subpackage Request
 * @see \Connectors\Request\HTTPMethod
 */

declare(strict_types=1);

namespace Connectors\Request;

use Connectors_ResponseCode;

/**
 * Central registry of the HTTP methods supported by the Connectors
 * module's request classes.
 *
 * This is the single source of truth for which methods are allowed,
 * whether they carry a request body, and which response codes count
 * as a success for each of them. Adding a new method is a single
 * change here, instead of three separate, easy-to-desynchronize
 * lists spread across {@see \Connectors_Request}.
 *
 * `HEAD` and `OPTIONS` are not supported yet, but are anticipated
 * future additions to this registry.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class HTTPMethod
{
    public const string GET = 'GET';
    public const string POST = 'POST';
    public const string PUT = 'PUT';

    /**
     * PEAR's `HTTP_Request2` class has no constant for this method,
     * so it is defined here instead.
     */
    public const string PATCH = 'PATCH';

    public const string DELETE = 'DELETE';

    /**
     * @var string[]
     */
    private const ALL = array(
        self::GET,
        self::POST,
        self::PUT,
        self::PATCH,
        self::DELETE
    );

    /**
     * @var array<string,bool>
     */
    private const ALLOWS_BODY = array(
        self::GET => false,
        self::POST => true,
        self::PUT => true,
        self::PATCH => true,
        self::DELETE => true
    );

    /**
     * Retrieves the list of all HTTP methods supported by the
     * Connectors module.
     *
     * @return string[]
     */
    public static function getAll() : array
    {
        return self::ALL;
    }

    /**
     * Checks whether the specified HTTP method is supported by
     * the Connectors module.
     *
     * @param string $method
     * @return bool
     */
    public static function isSupported(string $method) : bool
    {
        return in_array($method, self::ALL, true);
    }

    /**
     * Checks whether the specified HTTP method may carry a
     * request body.
     *
     * @param string $method
     * @return bool
     */
    public static function allowsBody(string $method) : bool
    {
        return self::ALLOWS_BODY[$method] ?? false;
    }

    /**
     * Retrieves the default list of HTTP response codes that are
     * considered successful for the specified HTTP method.
     *
     * @param string $method
     * @return int[]
     */
    public static function getDefaultSuccessCodes(string $method) : array
    {
        switch ($method) {
            case self::GET:
                return array(
                    Connectors_ResponseCode::HTTP_OK
                );

            case self::POST:
                return array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_CREATED,
                    Connectors_ResponseCode::HTTP_ACCEPTED
                );

            case self::PUT:
                return array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_CREATED,
                    Connectors_ResponseCode::HTTP_ACCEPTED,
                    Connectors_ResponseCode::HTTP_NO_CONTENT
                );

            case self::PATCH:
                return array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_ACCEPTED,
                    Connectors_ResponseCode::HTTP_NO_CONTENT
                );

            case self::DELETE:
                return array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_NO_CONTENT
                );

            default:
                return array(
                    Connectors_ResponseCode::HTTP_OK
                );
        }
    }
}
