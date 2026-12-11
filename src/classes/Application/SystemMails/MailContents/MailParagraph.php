<?php

declare(strict_types=1);

namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface;
use UI_Exception;

class MailParagraph extends BaseMailContent
{
    protected string $content = '';

    /**
     * @param string|number|StringableInterface|NULL $content
     * @throws UI_Exception
     */
    public function __construct($content)
    {
        $this->content = toString($content);
    }

    public function getContent() : string
    {
        return $this->content;
    }

    public function renderPlainText() : string
    {
        $html = preg_replace(array('/<br\s*\/?>/i', '/<\/p>/i'), array("\n", "\n\n"), $this->content) ?? $this->content;

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\n{3,}/', "\n\n", $text) ?? $text);
    }
}
