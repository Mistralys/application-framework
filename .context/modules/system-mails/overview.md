# System Mails - Overview
_SOURCE: System Mails Module Overview_
# System Mails Module Overview
```
// Structure of documents
└── src/
    └── classes/
        └── Application/
            └── SystemMails/
                └── README.md

```
###  Path: `/src/classes/Application/SystemMails/README.md`

```md
# System Mails

Sends the framework's own status mails, such as the deployment callback's
success and error mails. The module lives in `src/classes/Application/SystemMails`.

## Flow

```
AppFactory::createSystemMailer()   -> SystemMailer (sender, recipients, transport)
  SystemMailer::createMail()       -> SystemMail (subject, content blocks)
    SystemMail::send()             -> SystemMailTransportInterface::send(PHPMailer)
```

1. Get the shared `SystemMailer` from `AppFactory::createSystemMailer()` and create a mail with `createMail()`.
2. Set the subject and add content blocks (`para()`, `separator()`, `preformatted()`, `button()`), or set a plain body with `setBodyText()`.
3. `send()` builds one `PHPMailer` instance (UTF-8, subject, HTML body, plain-text alternative) and hands it to the mailer's transport.

```php
AppFactory::createSystemMailer()
    ->createMail()
    ->setSubject('Deployment finished')
    ->para('The deployment <b>succeeded</b>.')
    ->button('Open the application', 'https://example.com/')
    ->send();
```

`SystemMail` must not be instantiated directly in application code; its
constructor requires the `SystemMailer`.

## Subject and preheader

The subject is plain text and always single-line: runs of control characters
(including CR and LF) and Unicode line separators, with the spaces around them,
collapse into one space. A subject that ends up empty fails with
`ERROR_NO_SUBJECT_SET`. The subject and the preheader are plain text and are
escaped when rendered in the HTML layout.

To embed plain text in HTML content (for example in `para()`), escape it with
`SystemMail::escapeText()`. It is locale- and driver-independent, and replaces
invalid UTF-8 bytes with U+FFFD.

## Content blocks

| Block | Method | HTML | Plain text |
|---|---|---|---|
| Paragraph | `para()` | Text is HTML (not escaped) | Tags stripped; `<br>` becomes a newline and `</p>` a blank line |
| Preformatted | `preformatted()` | Escaped | Verbatim |
| Separator | `separator()` | Horizontal rule | Separator line |
| Button | `button($label, $url)` | Label is plain text and escaped; URL must be `https`, `http` or `mailto` (no relative URLs, whitespace or control characters) and is escaped. `button()` throws 159608 otherwise | `Label: URL` |

Custom blocks extend `BaseMailContent` and must implement both `renderHTML()`
and `renderPlainText()`.

A mail with only `setBodyText()` is sent as plain text. When a body text is
set on a mail with content blocks, it becomes the plain-text alternative
instead of the generated one.

## Failure contract

`SystemMail::createMailer()` and `send()` throw `SystemMailException` and log
the failure. Nothing returns silently. Callers that must not fail wrap the
call and log the exception.

| Code | Constant | Meaning |
|---|---|---|
| 159601 | `ERROR_NO_BODY_CONTENT` | The mail has no body content. |
| 159602 | `ERROR_NO_SUBJECT_SET` | The mail has no subject. |
| 159603 | `ERROR_NO_RECIPIENTS` | No recipients are configured. |
| 159604 | `ERROR_SEND_FAILED` | The transport failed; the transport's exception is the previous one. |
| 159605 | `ERROR_RECIPIENT_NOT_CONFIGURED` | `limitToRecipient()` got an address that is not configured. |
| 159606 | `ERROR_INVALID_ADDRESS` | A sender or recipient address is invalid. |
| 159607 | `ERROR_HTML_RENDERING_FAILED` | Rendering the HTML body failed; the original error is the previous one. |
| 159608 | `ERROR_INVALID_BUTTON_URL` | A button URL is not an allowed `https`, `http` or `mailto` URL. |

## Plain-text-only mode

`setPlainTextOnly()` is an opt-in for callers that have no working HTML layer
(for example a deploy callback that failed before the UI driver was ready).
The HTML is then never rendered and the body is `renderPlainText()`.

There is no automatic format fallback: if HTML rendering fails without this
opt-in, the mail throws 159607 and nothing is sent.

## Locale independence

The build and send path, exception messages, log lines and transport labels
are English literals and never call `t()`, so mails can be sent before
localization is initialized. Custom transports and content blocks must follow
the same rule. Translation is limited to the test screen and `TestMailSender`.

## Transport

`SystemMailTransportInterface` has `getLabel()`, `getDiagnostics()` and
`send(PHPMailer)`. The default is `MailFunctionTransport`, which uses PHP's
`mail()` function. The transport is chosen only by overriding
`SystemMailer::createTransport()`; there is deliberately no setter, because
the factory instance is process-wide. Tests instantiate a `SystemMailer`
subclass directly (see `TestSystemMailer` in the test stubs).

## Recipients

Recipients come from the `APP_RECIPIENTS_DEV` boot constant, a comma-separated
list, read through `AppConfig::getSystemEmailRecipients()`. It applies in all
environments, not only development; the name is historical. When the constant
is undefined or not a string, the getter returns an empty list and sending
fails with `ERROR_NO_RECIPIENTS`. `SystemMailer` is
the only reader of this setting inside the module. `limitToRecipient()` narrows
a mail to one configured address (case-insensitive).

## System mail test screen

Developer tools > "System mail test" (`devel.system-mail-test`, class
`SystemMailTestDevMode`, requires the developer right) shows the sender,
recipients and transport diagnostics, and sends a test mail with every block
type to one configured recipient via `TestMailSender`. The result, including
the error code, PHPMailer's error text and a link to the error log on failure,
is rendered in place. If no recipients are configured, a warning replaces the form.

## Why there is no `mail()` fallback

The system mailer used to hide failures: it built an empty mail and never sent
it, with no error. A fallback to a bare `mail()` call would hide a failing
transport again and bypass the logging and recipient rules. Boot-failure
fallbacks belong to the application's own dispatcher, not to framework code.

```