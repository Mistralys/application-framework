<?php

declare(strict_types=1);

namespace Application\SystemMails\MailContents;

class MailSeparator extends BaseMailContent
{
    public function renderPlainText() : string
    {
        return '----------------------------------------';
    }
}
