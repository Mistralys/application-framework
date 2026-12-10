<?php

declare(strict_types=1);

namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface;
use UI_Exception;

class MailPreformatted extends BaseMailContent
{
    protected string $content = '';

    /**
     * @param string|number|StringableInterface $content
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
        return $this->content;
    }
}
