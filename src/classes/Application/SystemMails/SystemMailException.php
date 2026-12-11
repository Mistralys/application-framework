<?php

declare(strict_types=1);

namespace Application\SystemMails;

use Application_Exception;

class SystemMailException extends Application_Exception
{
    /** The mail has no body content. */
    public const int ERROR_NO_BODY_CONTENT = 159601;
    /** The mail has no subject. */
    public const int ERROR_NO_SUBJECT_SET = 159602;
    /** The mail has no recipients when it is sent. */
    public const int ERROR_NO_RECIPIENTS = 159603;
    /** The transport failed to send the mail. */
    public const int ERROR_SEND_FAILED = 159604;
    /** No system recipients are configured in the application settings. */
    public const int ERROR_RECIPIENT_NOT_CONFIGURED = 159605;
    /** A sender or recipient address is not a valid email address. */
    public const int ERROR_INVALID_ADDRESS = 159606;
    /** Rendering the HTML body of the mail failed. */
    public const int ERROR_HTML_RENDERING_FAILED = 159607;
    /** A mail button URL is not an allowed https, http or mailto URL. */
    public const int ERROR_INVALID_BUTTON_URL = 159608;
}
