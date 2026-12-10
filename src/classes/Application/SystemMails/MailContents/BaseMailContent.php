<?php

declare(strict_types=1);

namespace Application\SystemMails\MailContents;

abstract class BaseMailContent
{
    /**
     * Renders the plain-text form of the content, for the
     * plain-text alternative of the mail.
     *
     * Must not use any translation function: the plain-text
     * path is independent of the selected locale.
     *
     * @return string
     */
    abstract public function renderPlainText() : string;
}
