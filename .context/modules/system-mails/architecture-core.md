# System Mails - Core Architecture
_SOURCE: SystemMailer, SystemMail, SystemMailException, content blocks, transport and diagnostics_
# SystemMailer, SystemMail, SystemMailException, content blocks, transport and diagnostics
```
// Structure of documents
└── src/
    └── classes/
        └── Application/
            └── SystemMails/
                └── Admin/
                    ├── Screens/
                    │   ├── SystemMailTestDevMode.php
                    ├── SystemMailAdminURLs.php
                    ├── SystemMailScreenRights.php
                └── Diagnostics/
                    ├── TestMailResult.php
                    ├── TestMailSender.php
                └── MailContents/
                    ├── BaseMailContent.php
                    ├── MailButton.php
                    ├── MailParagraph.php
                    ├── MailPreformatted.php
                    ├── MailSeparator.php
                └── SystemMail.php
                └── SystemMailException.php
                └── SystemMailer.php
                └── Transport/
                    └── MailFunctionTransport.php
                    └── SystemMailTransportInterface.php

```
###  Path: `/src/classes/Application/SystemMails/Admin/Screens/SystemMailTestDevMode.php`

```php
namespace Application\SystemMails\Admin\Screens;

use Application\Admin\Area\BaseMode as BaseMode;
use Application\Admin\Traits\DevelModeInterface as DevelModeInterface;
use Application\Admin\Traits\DevelModeTrait as DevelModeTrait;
use Application\AppFactory as AppFactory;
use Application\Development\DevManager as DevManager;
use Application\SystemMails\Admin\SystemMailScreenRights as SystemMailScreenRights;
use Application\SystemMails\Diagnostics\TestMailResult as TestMailResult;
use Application\SystemMails\Diagnostics\TestMailSender as TestMailSender;
use Application\SystemMails\SystemMailer as SystemMailer;
use UI as UI;
use UI_Themes_Theme_ContentRenderer as UI_Themes_Theme_ContentRenderer;

/**
 * Developer tools screen to send a test mail to one of the
 * configured system mail recipients.
 *
 * NOTE: The constructor must stay free of side effects, since the
 * developer area instantiates all of its subscreens.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailTestDevMode extends BaseMode implements DevelModeInterface
{
	use DevelModeTrait;

	public const URL_NAME = 'system-mail-test';
	public const FORM_NAME = 'system_mail_test';
	public const FIELD_RECIPIENT = 'recipient';
	public const FIELD_NOTE = 'note';

	public function getURLName(): string
	{
		/* ... */
	}


	public function getRequiredRight(): string
	{
		/* ... */
	}


	public function getNavigationTitle(): string
	{
		/* ... */
	}


	public function getTitle(): string
	{
		/* ... */
	}


	public function getDevCategory(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Admin/SystemMailAdminURLs.php`

```php
namespace Application\SystemMails\Admin;

use Application\Development\Admin\Screens\DevelArea as DevelArea;
use Application\SystemMails\Admin\Screens\SystemMailTestDevMode as SystemMailTestDevMode;
use UI\AdminURLs\AdminURL as AdminURL;
use UI\AdminURLs\AdminURLInterface as AdminURLInterface;

/**
 * Admin URLs of the system mail module screens.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailAdminURLs
{
	public function testMail(): AdminURLInterface
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Admin/SystemMailScreenRights.php`

```php
namespace Application\SystemMails\Admin;

use Application_User as Application_User;

/**
 * Rights required by the screens of the system mail module.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailScreenRights
{
	public const SCREEN_TEST_MAIL = Application_User::RIGHT_DEVELOPER;
}


```
###  Path: `/src/classes/Application/SystemMails/Diagnostics/TestMailResult.php`

```php
namespace Application\SystemMails\Diagnostics;

use Application\SystemMails\SystemMailException as SystemMailException;
use DateTimeImmutable as DateTimeImmutable;

/**
 * The outcome of a test mail sent by the {@see TestMailSender}.
 *
 * @package Application
 * @subpackage SystemMails
 */
class TestMailResult
{
	public function isSuccess(): bool
	{
		/* ... */
	}


	public function getRecipient(): string
	{
		/* ... */
	}


	public function getTransportLabel(): string
	{
		/* ... */
	}


	public function getSentAt(): DateTimeImmutable
	{
		/* ... */
	}


	public function getException(): ?SystemMailException
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Diagnostics/TestMailResult.php`

```php
namespace Application\SystemMails\Diagnostics;

use Application\SystemMails\SystemMailException as SystemMailException;
use DateTimeImmutable as DateTimeImmutable;

/**
 * The outcome of a test mail sent by the {@see TestMailSender}.
 *
 * @package Application
 * @subpackage SystemMails
 */
class TestMailResult
{
	public function isSuccess(): bool
	{
		/* ... */
	}


	public function getRecipient(): string
	{
		/* ... */
	}


	public function getTransportLabel(): string
	{
		/* ... */
	}


	public function getSentAt(): DateTimeImmutable
	{
		/* ... */
	}


	public function getException(): ?SystemMailException
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Diagnostics/TestMailSender.php`

```php
namespace Application\SystemMails\Diagnostics;

use Application\SystemMails\SystemMail as SystemMail;
use Application\SystemMails\SystemMailException as SystemMailException;
use Application\SystemMails\SystemMailer as SystemMailer;
use DateTimeImmutable as DateTimeImmutable;

/**
 * Sends a diagnostic test mail to one of the configured system recipients
 * and reports the outcome as a {@see TestMailResult}. Failures are returned,
 * not thrown, so that the caller can show the full detail.
 *
 * Translation is allowed here: this class only runs in a booted UI. The
 * mail send path itself stays free of translation.
 *
 * @package Application
 * @subpackage SystemMails
 */
class TestMailSender
{
	public function send(string $recipient, string $note, string $requestedBy, string $screenURL): TestMailResult
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Diagnostics/TestMailSender.php`

```php
namespace Application\SystemMails\Diagnostics;

use Application\SystemMails\SystemMail as SystemMail;
use Application\SystemMails\SystemMailException as SystemMailException;
use Application\SystemMails\SystemMailer as SystemMailer;
use DateTimeImmutable as DateTimeImmutable;

/**
 * Sends a diagnostic test mail to one of the configured system recipients
 * and reports the outcome as a {@see TestMailResult}. Failures are returned,
 * not thrown, so that the caller can show the full detail.
 *
 * Translation is allowed here: this class only runs in a booted UI. The
 * mail send path itself stays free of translation.
 *
 * @package Application
 * @subpackage SystemMails
 */
class TestMailSender
{
	public function send(string $recipient, string $note, string $requestedBy, string $screenURL): TestMailResult
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/BaseMailContent.php`

```php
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
	abstract public function renderPlainText(): string;
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/BaseMailContent.php`

```php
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
	abstract public function renderPlainText(): string;
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailButton.php`

```php
namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use Application\SystemMails\SystemMailException as SystemMailException;
use UI_Exception as UI_Exception;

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
	public const ALLOWED_URL_SCHEMES = ['https', 'http', 'mailto'];

	/**
	 * Whether the URL may be used for a button. Fails closed: the URL
	 * must start with an allowed scheme (case-insensitive), have content
	 * after it, and contain no whitespace or control characters and no
	 * invalid UTF-8.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function isAllowedURL(string $url): bool
	{
		/* ... */
	}


	public function getLabel(): string
	{
		/* ... */
	}


	public function getURL(): string
	{
		/* ... */
	}


	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailButton.php`

```php
namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use Application\SystemMails\SystemMailException as SystemMailException;
use UI_Exception as UI_Exception;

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
	public const ALLOWED_URL_SCHEMES = ['https', 'http', 'mailto'];

	/**
	 * Whether the URL may be used for a button. Fails closed: the URL
	 * must start with an allowed scheme (case-insensitive), have content
	 * after it, and contain no whitespace or control characters and no
	 * invalid UTF-8.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function isAllowedURL(string $url): bool
	{
		/* ... */
	}


	public function getLabel(): string
	{
		/* ... */
	}


	public function getURL(): string
	{
		/* ... */
	}


	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailParagraph.php`

```php
namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use UI_Exception as UI_Exception;

class MailParagraph extends BaseMailContent
{
	public function getContent(): string
	{
		/* ... */
	}


	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailParagraph.php`

```php
namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use UI_Exception as UI_Exception;

class MailParagraph extends BaseMailContent
{
	public function getContent(): string
	{
		/* ... */
	}


	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailPreformatted.php`

```php
namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use UI_Exception as UI_Exception;

class MailPreformatted extends BaseMailContent
{
	public function getContent(): string
	{
		/* ... */
	}


	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailPreformatted.php`

```php
namespace Application\SystemMails\MailContents;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use UI_Exception as UI_Exception;

class MailPreformatted extends BaseMailContent
{
	public function getContent(): string
	{
		/* ... */
	}


	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailSeparator.php`

```php
namespace Application\SystemMails\MailContents;

class MailSeparator extends BaseMailContent
{
	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/MailContents/MailSeparator.php`

```php
namespace Application\SystemMails\MailContents;

class MailSeparator extends BaseMailContent
{
	public function renderPlainText(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/SystemMail.php`

```php
namespace Application\SystemMails;

use AppUtils\Interfaces\StringableInterface as StringableInterface;
use Application\SystemMails\MailContents\BaseMailContent as BaseMailContent;
use Application\SystemMails\MailContents\MailButton as MailButton;
use Application\SystemMails\MailContents\MailParagraph as MailParagraph;
use Application\SystemMails\MailContents\MailPreformatted as MailPreformatted;
use Application\SystemMails\MailContents\MailSeparator as MailSeparator;
use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Traits_Loggable as Application_Traits_Loggable;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer as PHPMailer;
use Throwable as Throwable;
use UI as UI;
use UI_Exception as UI_Exception;
use template_default_system_mail_html_email as template_default_system_mail_html_email;

/**
 * A system mail: a plain state holder (subject, content blocks, optional
 * plain text body, restricted recipient) that builds exactly one
 * PHPMailer instance in {@see self::createMailer()} and sends it through
 * the transport of its {@see SystemMailer}.
 *
 * ## Failure contract
 *
 * Nothing fails silently. Assembling and sending throw a
 * {@see SystemMailException}, which logs itself:
 *
 * - {@see SystemMailException::ERROR_NO_RECIPIENTS}: no recipients.
 * - {@see SystemMailException::ERROR_NO_SUBJECT_SET}: no subject.
 * - {@see SystemMailException::ERROR_NO_BODY_CONTENT}: no content blocks and no body text.
 * - {@see SystemMailException::ERROR_INVALID_ADDRESS}: invalid sender or recipient address.
 * - {@see SystemMailException::ERROR_HTML_RENDERING_FAILED}: rendering the HTML failed;
 *   there is no fallback, use {@see self::setPlainTextOnly()} to opt in to plain text.
 * - {@see SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED}: {@see self::limitToRecipient()}
 *   was given an address that is not configured.
 * - {@see SystemMailException::ERROR_SEND_FAILED}: the transport failed; the original
 *   exception is the previous exception.
 *
 * ## Locale independence
 *
 * No translation functions are used on the build and send path: messages,
 * developer details and log lines are English literals. External text
 * (subject, addresses, error info) is only ever passed as log format arguments.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMail implements Application_Interfaces_Loggable
{
	use Application_Traits_Loggable;

	public function getLogIdentifier(): string
	{
		/* ... */
	}


	/**
	 * The single way to embed plain text in HTML mail content.
	 * Locale- and driver-independent, so it is safe to use before
	 * the application has finished booting. Invalid UTF-8 bytes
	 * are replaced with U+FFFD instead of emptying the result.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function escapeText(string $text): string
	{
		/* ... */
	}


	public function getPreheaderText(): string
	{
		/* ... */
	}


	/**
	 * Sets the preheader text. It is plain text, and is escaped
	 * when rendered in the HTML layout.
	 *
	 * @param string|number|StringableInterface $text
	 * @return $this
	 * @throws UI_Exception
	 */
	public function setPreheaderText($text): self
	{
		/* ... */
	}


	/**
	 * Sets the subject. It is plain text and always single-line: each
	 * run of control characters (including CR and LF) and of Unicode
	 * line/paragraph separators, with the spaces around it, is collapsed into one space, and the
	 * result is trimmed. It is escaped when rendered in the HTML layout.
	 *
	 * @param string|number|StringableInterface $title
	 * @return $this
	 * @throws UI_Exception
	 */
	public function setSubject($title): self
	{
		/* ... */
	}


	/**
	 * @return BaseMailContent[]
	 */
	public function getContents(): array
	{
		/* ... */
	}


	/**
	 * Adds a paragraph. The text is HTML by contract (not escaped),
	 * for use within the mailing's body. The frame around this,
	 * from the head to the footer, is added automatically.
	 *
	 * @param string|number|StringableInterface $text
	 * @return $this
	 * @throws UI_Exception
	 */
	public function para($text): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 */
	public function separator(): self
	{
		/* ... */
	}


	/**
	 * @param string|number|StringableInterface $text
	 * @return $this
	 * @throws UI_Exception
	 */
	public function preformatted($text): self
	{
		/* ... */
	}


	/**
	 * Adds a button. The label is plain text (escaped when rendered
	 * in the HTML mail, used verbatim in the plain text alternative).
	 * The URL must be an https, http or mailto URL, see
	 * {@see MailButton::isAllowedURL()}; it is escaped when rendered.
	 *
	 * @param string|number|StringableInterface $label Plain text.
	 * @param string $url
	 * @return self
	 * @throws UI_Exception
	 * @throws SystemMailException {@see SystemMailException::ERROR_INVALID_BUTTON_URL} if the URL is not allowed.
	 */
	public function button($label, string $url): self
	{
		/* ... */
	}


	/**
	 * Plain text to use for the mail body.
	 *
	 * Without content blocks, the mail is sent as a plain text mail with
	 * this text as its body. With content blocks, it is used as the
	 * plain-text alternative of the HTML mail instead of the generated one.
	 *
	 * @param string|number|StringableInterface $body
	 * @return $this
	 * @throws UI_Exception
	 */
	public function setBodyText($body): self
	{
		/* ... */
	}


	public function getBodyText(): string
	{
		/* ... */
	}


	/**
	 * Opts in to sending the mail as plain text only, even when it has
	 * content blocks. The HTML is then never rendered.
	 *
	 * @param bool $enabled
	 * @return $this
	 */
	public function setPlainTextOnly(bool $enabled = true): self
	{
		/* ... */
	}


	public function isPlainTextOnly(): bool
	{
		/* ... */
	}


	/**
	 * Restricts the mail to a single recipient, which must be one of the
	 * configured system recipients (compared case-insensitively).
	 *
	 * @param string $email
	 * @return $this
	 * @throws SystemMailException {@see SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED}
	 */
	public function limitToRecipient(string $email): self
	{
		/* ... */
	}


	/**
	 * The effective recipients: the restricted recipient if set,
	 * otherwise all configured system recipients.
	 *
	 * @return string[]
	 */
	public function getRecipients(): array
	{
		/* ... */
	}


	public function getSubject(): string
	{
		/* ... */
	}


	/**
	 * Creates the fully configured PHPMailer instance used to send the email.
	 *
	 * @return PHPMailer
	 * @throws SystemMailException
	 */
	public function createMailer(): PHPMailer
	{
		/* ... */
	}


	/**
	 * Sends the mail through the transport of the system mailer.
	 *
	 * @return $this
	 * @throws SystemMailException
	 */
	public function send(): self
	{
		/* ... */
	}


	/**
	 * Renders the plain-text form of the content blocks,
	 * joined by blank lines.
	 *
	 * @return string
	 */
	public function renderPlainText(): string
	{
		/* ... */
	}


	/**
	 * @return string
	 * @throws UI_Exception
	 * @see template_default_system_mail_html_email
	 */
	public function renderHTML(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/SystemMailException.php`

```php
namespace Application\SystemMails;

use Application_Exception as Application_Exception;

class SystemMailException extends Application_Exception
{
	/** The mail has no body content. */
	public const ERROR_NO_BODY_CONTENT = 159601;

	/** The mail has no subject. */
	public const ERROR_NO_SUBJECT_SET = 159602;

	/** The mail has no recipients when it is sent. */
	public const ERROR_NO_RECIPIENTS = 159603;

	/** The transport failed to send the mail. */
	public const ERROR_SEND_FAILED = 159604;

	/** No system recipients are configured in the application settings. */
	public const ERROR_RECIPIENT_NOT_CONFIGURED = 159605;

	/** A sender or recipient address is not a valid email address. */
	public const ERROR_INVALID_ADDRESS = 159606;

	/** Rendering the HTML body of the mail failed. */
	public const ERROR_HTML_RENDERING_FAILED = 159607;

	/** A mail button URL is not an allowed https, http or mailto URL. */
	public const ERROR_INVALID_BUTTON_URL = 159608;
}


```
###  Path: `/src/classes/Application/SystemMails/SystemMailer.php`

```php
namespace Application\SystemMails;

use Application\ConfigSettings\AppConfig as AppConfig;
use Application\SystemMails\Admin\SystemMailAdminURLs as SystemMailAdminURLs;
use Application\SystemMails\Transport\MailFunctionTransport as MailFunctionTransport;
use Application\SystemMails\Transport\SystemMailTransportInterface as SystemMailTransportInterface;

/**
 * Entry point of the system mail module: creates mails and owns
 * everything the mails share, namely the sender, the configured
 * recipients and the transport used to deliver them.
 *
 * ## Failure contract
 *
 * A mail created here never fails silently: assembling or sending it
 * throws a {@see SystemMailException} (and logs it), see {@see SystemMail}.
 *
 * ## Transport
 *
 * The transport is chosen by {@see self::createTransport()} and is
 * deliberately not replaceable at runtime: the instance returned by the
 * application factory is process-wide, so a setter would be a global
 * mutator. Tests subclass the mailer and override the factory method.
 *
 * ## Locale independence
 *
 * Nothing on the send path uses translation functions: messages,
 * developer details and log lines are English literals, so that mail
 * delivery does not depend on the selected UI locale.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailer
{
	public function createMail(): SystemMail
	{
		/* ... */
	}


	public function getSenderEmail(): string
	{
		/* ... */
	}


	public function getSenderName(): string
	{
		/* ... */
	}


	/**
	 * The only reader of the recipient configuration in the module.
	 *
	 * @return string[]
	 */
	public function getConfiguredRecipients(): array
	{
		/* ... */
	}


	/**
	 * Gets the transport mails are sent with. The same instance
	 * is returned on every call.
	 */
	public function getTransport(): SystemMailTransportInterface
	{
		/* ... */
	}


	/**
	 * Admin URLs of the system mail screens.
	 */
	public function adminURL(): SystemMailAdminURLs
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Transport/MailFunctionTransport.php`

```php
namespace Application\SystemMails\Transport;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer as PHPMailer;

/**
 * Default transport: sends via the PHP `mail()` function.
 *
 * Label and diagnostics are locale-independent (no `t()` calls), as
 * required by {@see SystemMailTransportInterface}.
 *
 * @package Application
 * @subpackage SystemMails
 */
class MailFunctionTransport implements SystemMailTransportInterface
{
	public function getLabel(): string
	{
		/* ... */
	}


	public function getDiagnostics(): array
	{
		/* ... */
	}


	public function send(PHPMailer $mail): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Transport/MailFunctionTransport.php`

```php
namespace Application\SystemMails\Transport;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer as PHPMailer;

/**
 * Default transport: sends via the PHP `mail()` function.
 *
 * Label and diagnostics are locale-independent (no `t()` calls), as
 * required by {@see SystemMailTransportInterface}.
 *
 * @package Application
 * @subpackage SystemMails
 */
class MailFunctionTransport implements SystemMailTransportInterface
{
	public function getLabel(): string
	{
		/* ... */
	}


	public function getDiagnostics(): array
	{
		/* ... */
	}


	public function send(PHPMailer $mail): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/SystemMails/Transport/SystemMailTransportInterface.php`

```php
namespace Application\SystemMails\Transport;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer as PHPMailer;

/**
 * Transport used by the system mailer to hand a fully assembled
 * mail over for delivery.
 *
 * NOTE: The label and diagnostics are used on the send path and in
 * logs, so they must not depend on a selected locale (no `t()` calls).
 *
 * @package Application
 * @subpackage SystemMails
 */
interface SystemMailTransportInterface
{
	/**
	 * Human-readable transport label. Locale-independent.
	 */
	public function getLabel(): string;


	/**
	 * Transport settings relevant for troubleshooting. Locale-independent.
	 *
	 * @return array<string,string>
	 */
	public function getDiagnostics(): array;


	/**
	 * Sends the mail.
	 *
	 * @param PHPMailer $mail
	 * @return void
	 * @throws PHPMailerException If the mail could not be sent.
	 */
	public function send(PHPMailer $mail): void;
}


```
###  Path: `/src/classes/Application/SystemMails/Transport/SystemMailTransportInterface.php`

```php
namespace Application\SystemMails\Transport;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer as PHPMailer;

/**
 * Transport used by the system mailer to hand a fully assembled
 * mail over for delivery.
 *
 * NOTE: The label and diagnostics are used on the send path and in
 * logs, so they must not depend on a selected locale (no `t()` calls).
 *
 * @package Application
 * @subpackage SystemMails
 */
interface SystemMailTransportInterface
{
	/**
	 * Human-readable transport label. Locale-independent.
	 */
	public function getLabel(): string;


	/**
	 * Transport settings relevant for troubleshooting. Locale-independent.
	 *
	 * @return array<string,string>
	 */
	public function getDiagnostics(): array;


	/**
	 * Sends the mail.
	 *
	 * @param PHPMailer $mail
	 * @return void
	 * @throws PHPMailerException If the mail could not be sent.
	 */
	public function send(PHPMailer $mail): void;
}


```