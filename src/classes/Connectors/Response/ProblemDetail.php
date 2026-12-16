<?php
/**
 * @package Connectors
 * @subpackage Response
 * @see \Connectors\Response\ProblemDetail
 */

declare(strict_types=1);

namespace Connectors\Response;

use AppUtils\ArrayDataCollection;
use AppUtils\ConvertHelper;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException;
use HTTP_Request2_Response;

/**
 * Immutable value object for an RFC 9457 "problem details" document.
 *
 * Parsing is lenient: input that cannot be interpreted as a problem
 * yields `null` from the JSON and HTTP factories instead of an
 * exception, so callers can fall back to a general error message.
 * A body prefixed with a UTF-8 byte order mark is tolerated.
 *
 * Responses with the media type {@see self::MEDIA_TYPE} accept any JSON
 * object. For other media types (services such as CoMa and Pigeon send
 * problem bodies as plain `application/json`), the JSON object must
 * have a valid string `type` or `title` member to be treated as a problem.
 *
 * @package Connectors
 * @subpackage Response
 */
final class ProblemDetail
{
    public const string MEDIA_TYPE = 'application/problem+json';

    public const string KEY_TYPE = 'type';
    public const string KEY_TITLE = 'title';
    public const string KEY_STATUS = 'status';
    public const string KEY_DETAIL = 'detail';
    public const string KEY_INSTANCE = 'instance';

    public const string TYPE_ABOUT_BLANK = 'about:blank';

    private const string UTF8_BOM = "\xEF\xBB\xBF";

    private const array STANDARD_KEYS = array(
        self::KEY_TYPE,
        self::KEY_TITLE,
        self::KEY_STATUS,
        self::KEY_DETAIL,
        self::KEY_INSTANCE
    );

    private ArrayDataCollection $data;
    private ?int $httpStatus;

    /**
     * @param array<string,mixed> $data
     * @param int|null $httpStatus
     */
    private function __construct(array $data, ?int $httpStatus)
    {
        $this->data = ArrayDataCollection::create($data);
        $this->httpStatus = $httpStatus;
    }

    /**
     * Creates an instance from an already decoded problem document.
     * No validation is done: wrongly typed members are ignored by
     * the accessors.
     *
     * @param array<string,mixed> $data
     * @param int|null $httpStatus The HTTP status to fall back to if the document has no valid `status` member.
     * @return self
     */
    public static function fromArray(array $data, ?int $httpStatus = null) : self
    {
        return new self($data, $httpStatus);
    }

    /**
     * Attempts to create an instance from a JSON string.
     *
     * @param string $body
     * @param int|null $httpStatus The HTTP status to fall back to if the document has no valid `status` member.
     * @param bool $requireStandardMember Whether the JSON object must have a valid string `type` or `title`.
     * @return self|null `null` if the body is not a JSON object, or lacks the required standard member.
     */
    public static function fromJSON(string $body, ?int $httpStatus = null, bool $requireStandardMember = true) : ?self
    {
        $body = trim($body);

        // RFC 8259 section 8.1 lets parsers ignore a leading BOM,
        // and trim() does not remove it.
        if(str_starts_with($body, self::UTF8_BOM)) {
            $body = trim(substr($body, strlen(self::UTF8_BOM)));
        }

        // A JSON array or scalar is not a problem document. Once decoded,
        // an object with integer-like member names (`{"0":"a"}`) cannot be
        // told apart from a list, and an empty array not from an empty
        // object, so this check on the object notation alone excludes
        // JSON arrays.
        if(!str_starts_with($body, '{')) {
            return null;
        }

        try {
            $data = ConvertHelper::json2array($body);
        } catch (JSONConverterException) {
            return null;
        }

        if($requireStandardMember && !self::hasStandardMember($data)) {
            return null;
        }

        return new self($data, $httpStatus);
    }

    /**
     * Attempts to create an instance from an HTTP response, using its
     * status as fallback for the `status` member.
     *
     * An `application/problem+json` document is parsed for any status.
     * Plain JSON is only considered a problem document for error
     * statuses (400 and above), so a successful payload that happens
     * to have a `title` member is never mistaken for one.
     *
     * @param HTTP_Request2_Response $response
     * @return self|null `null` if the response does not contain a problem document.
     */
    public static function fromHTTPResponse(HTTP_Request2_Response $response) : ?self
    {
        $plainJSON = !self::isProblemMediaType((string)$response->getHeader('content-type'));

        if($plainJSON && $response->getStatus() < 400) {
            return null;
        }

        return self::fromJSON(
            (string)$response->getBody(),
            $response->getStatus(),
            $plainJSON
        );
    }

    private static function isProblemMediaType(string $contentType) : bool
    {
        $mediaType = strtolower(trim(explode(';', $contentType)[0]));

        return $mediaType === self::MEDIA_TYPE;
    }

    /**
     * @param array<mixed> $data
     */
    private static function hasStandardMember(array $data) : bool
    {
        foreach(array(self::KEY_TYPE, self::KEY_TITLE) as $key)
        {
            if(isset($data[$key]) && is_string($data[$key]) && trim($data[$key]) !== '') {
                return true;
            }
        }

        return false;
    }

    private function getStringMember(string $key) : string
    {
        $value = $this->data->getKey($key);

        return is_string($value) ? $value : '';
    }

    /**
     * The problem type URI, or {@see self::TYPE_ABOUT_BLANK} if absent.
     */
    public function getType() : string
    {
        $type = $this->getStringMember(self::KEY_TYPE);

        if($type === '') {
            return self::TYPE_ABOUT_BLANK;
        }

        return $type;
    }

    public function getTitle() : string
    {
        return $this->getStringMember(self::KEY_TITLE);
    }

    public function getDetail() : string
    {
        return $this->getStringMember(self::KEY_DETAIL);
    }

    public function getInstance() : string
    {
        return $this->getStringMember(self::KEY_INSTANCE);
    }

    /**
     * The `status` member, or else the HTTP status the instance
     * was created with.
     */
    public function getStatus() : ?int
    {
        $status = $this->data->getKey(self::KEY_STATUS);

        if(is_int($status)) {
            return $status;
        }

        return $this->httpStatus;
    }

    /**
     * All members that are not one of the standard problem members.
     *
     * @return array<string,mixed>
     */
    public function getExtensions() : array
    {
        $extensions = array();

        foreach($this->data->getData() as $name => $value)
        {
            if(!in_array($name, self::STANDARD_KEYS, true)) {
                $extensions[(string)$name] = $value;
            }
        }

        return $extensions;
    }

    public function hasExtension(string $name) : bool
    {
        return array_key_exists($name, $this->getExtensions());
    }

    public function getExtension(string $name) : mixed
    {
        return $this->getExtensions()[$name] ?? null;
    }

    /**
     * The complete problem document: the standard members that are
     * present, plus the extension members.
     *
     * @return array<string,mixed>
     */
    public function toArray() : array
    {
        return $this->data->getData();
    }

    /**
     * Whether the problem type matches the slug: either the full type
     * exactly, or the part after the last `:` or `/`.
     *
     * Example: the slug `unknown-template` matches
     * `urn:problem:vnd.ionos.coma:unknown-template`.
     *
     * @param string $slug An empty slug never matches.
     */
    public function hasProblemType(string $slug) : bool
    {
        if($slug === '') {
            return false;
        }

        $type = $this->getType();

        if($type === $slug) {
            return true;
        }

        return str_ends_with($type, ':' . $slug) || str_ends_with($type, '/' . $slug);
    }

    /**
     * A single user-facing message built from title and detail:
     *
     * - Both blank: `''`.
     * - Title blank, detail present: the trimmed detail alone.
     * - Detail blank, or equal to the (trimmed) title: the trimmed title alone.
     * - Both present and different: `'{title}: {detail}'`.
     *
     * The text is untrusted remote content: the caller must escape it
     * when rendering it, e.g. into HTML.
     */
    public function getUserMessage() : string
    {
        $title = trim($this->getTitle());
        $detail = trim($this->getDetail());

        if($title === '') {
            return $detail;
        }

        if($detail === '' || $detail === $title) {
            return $title;
        }

        return $title . ': ' . $detail;
    }
}
