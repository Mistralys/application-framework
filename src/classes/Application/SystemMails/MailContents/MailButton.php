<?php

declare(strict_types=1);

namespace Application\SystemMails\MailContents;

use Application\SystemMails\SystemMailException;
use AppUtils\Interfaces\StringableInterface;
use UI_Exception;

/**
 * A call-to-action button. The label is plain text; the URL must
 * pass {@see self::isAllowedURL()}.
 */
class MailButton extends BaseMailContent
{
    /**
     * The URL schemes a button may link to. Relative URLs are not
     * allowed, mail clients cannot resolve them.
     */
    public const array ALLOWED_URL_SCHEMES = array('https', 'http', 'mailto');

    private string $label;
    private string $url;

    /**
     * @param string|number|StringableInterface $label Plain text.
     * @param string $url
     * @throws UI_Exception
     * @throws SystemMailException {@see SystemMailException::ERROR_INVALID_BUTTON_URL} if the URL is not allowed.
     */
    public function __construct($label, string $url)
    {
        if(!self::isAllowedURL($url)) {
            throw new SystemMailException(
                'The mail button URL must be an https, http or mailto URL.',
                // Scrubbed: invalid UTF-8 would break the JSON error log entry.
                sprintf('Offending URL: [%s].', mb_scrub($url, 'UTF-8')),
                SystemMailException::ERROR_INVALID_BUTTON_URL
            );
        }

        $this->label = toString($label);
        $this->url = $url;
    }

    /**
     * Whether the URL may be used for a button. Fails closed: the URL
     * must start with an allowed scheme (case-insensitive), have content
     * after it, and contain no whitespace or control characters and no
     * invalid UTF-8.
     *
     * @param string $url
     * @return bool
     */
    public static function isAllowedURL(string $url) : bool
    {
        // Web schemes need the authority marker, mailto has none.
        $prefixes = array_map(
            static fn(string $scheme) : string => preg_quote($scheme, '/').(str_starts_with($scheme, 'http') ? ':\/\/' : ':'),
            self::ALLOWED_URL_SCHEMES
        );

        // The u modifier makes the match fail on invalid UTF-8.
        return preg_match('/\A(?:'.implode('|', $prefixes).')[^\s\p{C}]+\z/iu', $url) === 1;
    }

    public function getLabel() : string
    {
        return $this->label;
    }

    public function getURL() : string
    {
        return $this->url;
    }

    public function renderPlainText() : string
    {
        return $this->label.': '.$this->url;
    }
}
