# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.7.0

## Prior Project Context
- Strategic vision (mid-term) asks for better test coverage and stricter typing. The system mailer has no test that builds or sends a mail; this plan adds that coverage and tightens `SystemMail`'s types.
- Insight e6ab05be (admin screens end in `redirect()`, which exits in CLI, so their logic cannot be tested in place) shapes the screen design: the send-and-report logic lives in a plain class (`TestMailSender`), and the screen only wires the form to it.
- Insight 3a74217c (memoized state on shared `AppFactory` instances leaks between tests) applies because `AppFactory::createSystemMailer()` returns a process-wide instance. The plan therefore gives `SystemMailer` no public transport mutator: tests instantiate a named stub mailer directly, carrying its own transport and recipients, so the shared instance is never changed and no `tearDown()` reset is needed.
- Insight b4dd7505 (Loggable caches its logging state per instance; PHPStan rejects property access on anonymous subclasses) is why the test doubles are named stub classes.
- Insight ea2df729 (never pass external text as a sprintf format string) applies to every new log call that carries a PHPMailer error message or an exception message.
- The five most recent framework projects (Connectors write requests lineage) ran in the `hcp-platform` workspace checkout and target v7.9.0. They are not merged into this checkout's `main`, which affects the version number chosen in step 13.

## Summary
The framework's system mailer (`Application\SystemMails\SystemMail`) has never sent a mail. Subject and body are stored on one PHPMailer instance while a second, empty one is sent. The HTML branch is guarded by a property that does not exist, so PHPMailer fails with "Message body empty", and the failure is discarded. A missing recipient list also returns silently. The HCP Editor's deployment callback therefore never sent a success or error mail. This plan rebuilds the mail assembly so that subject, HTML body and a plain-text alternative reach the instance that is sent. Every send failure (no recipients, invalid address, HTML rendering failure, transport failure) becomes a `SystemMailException` that is logged to the framework error log and to the instance logger. The transport moves behind a small interface so that it can be tested and replaced. The deployment callback is reworked so its error mail can be built even when the bootstrap failed before the driver existed. A new Developer tools screen, "System mail test", sends a test mail to one of the configured recipients and shows the configuration and the full result. The plan also answers the question of a `mail()` fallback inside the framework: no transport fallback is added (see Rationale). A failing HTML render is reported like every other failure rather than silently degraded; instead, a caller that knows the HTML layer is unavailable, such as the deployment callback before the driver exists, explicitly asks for a plain-text-only mail, so a half-booted application can still report its failure.

## Architectural Context
- **System mailer module** (`src/classes/Application/SystemMails/`): `SystemMailer` (factory, obtained through `AppFactory::createSystemMailer()`, which memoizes one instance per process), `SystemMail` (builder plus send), `SystemMailException` (codes `159601`, `159602`), and content blocks in `MailContents/` (`BaseMailContent` is an empty abstract class; `MailParagraph`, `MailPreformatted`, `MailButton`, `MailSeparator`).
- **HTML template** `src/themes/default/templates/system-mail/html-email.php` (`template_default_system_mail_html_email`) renders the content blocks through an `instanceof` chain. It can be overridden by application themes and needs the driver for its footer.
- **Configuration**: sender and name come from `APP_SYSTEM_EMAIL` / `APP_SYSTEM_NAME` (`AppConfig::getSystemEmail()` / `getSystemName()`). Recipients come from the comma-separated `APP_RECIPIENTS_DEV` (`BaseConfigRegistry::SYSTEM_EMAIL_RECIPIENTS`, set by `BaseEnvironmentsConfig::configureSoftcoreSettings()` for every environment) and have no `AppConfig` getter.
- **Only caller**: `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php`. `_boot()` runs the deployment, then sends a success or error mail in a try/catch that only logs, then sets the HTTP code and exits. `sendMailError()` reads `$this->driver`, a typed property that is uninitialized when the failure happened before `initDriver()` (`src/classes/Application/Bootstrap/Screen.php` L38, L70–L95).
- **Error logging**: `Application_Exception` (base of `SystemMailException`) writes itself to the framework error log on destruct (`src/classes/_deprecated/Exception.php`). The log is visible in Developer tools > Error log (`AppDevAdminURLs::errorLog()`).
- **Developer tools**: `DevelArea` (`src/classes/Application/Development/Admin/Screens/DevelArea.php`) lists every screen that implements `DevelModeInterface` and uses `DevelModeTrait`. The build-time `AdminScreenIndexer` discovers screens and writes the git-tracked `tests/application/storage/admin/sitemap.php`. Access is a rights constant equal to `Application_User::RIGHT_DEVELOPER`. The module-local pattern is `src/classes/DeeplHelper/Admin/` (`DeepLTestScreen`, `DeeplScreenRights`, `DeeplAdminURLs`, exposed through `DeeplHelper::adminURL()`).
- **Transport**: PHPMailer 6.12 (`^v6.9.1`) in `isMail()` mode, which means PHP `mail()` and the host's `sendmail_path` MTA.

## Approach / Architecture

### 1. Mail assembly (`SystemMail`)
`SystemMail` becomes a plain state holder. Subject, plain body text, preheader, content blocks and an optional recipient restriction are kept in typed properties, and no PHPMailer exists until `createMailer()` runs. `createMailer() : PHPMailer` (no longer nullable) validates first, then builds a single `new PHPMailer(true)` (exceptions on) with:
- `CharSet = 'UTF-8'`, `setFrom(SystemMailer::getSenderEmail(), getSenderName())`, one `addAddress()` per effective recipient, `Subject`.
- **Body composition:**
  - Content blocks present: HTML `Body` from `renderHTML()`, and `AltBody` from the explicit body text when one was set, otherwise from the new `renderPlainText()`.
  - Only body text present: a plain-text mail (`isHTML(false)`, `Body` = body text).
  - **Plain-text-only mode (opt-in):** `setPlainTextOnly(bool $enabled = true) : self` makes the mail a plain-text mail even when content blocks are present: `isHTML(false)`, `Body` = the explicit body text when set, otherwise `renderPlainText()`. `renderHTML()` is never called in this mode, so it needs neither the driver nor the UI layer. The caller decides; `SystemMail` never switches format on its own.
- **HTML rendering failure:** when `renderHTML()` throws, `createMailer()` wraps it as `159607 ERROR_HTML_RENDERING_FAILED` with the original as previous. There is no automatic fallback to plain text: a broken template fails as loudly as a broken transport.
- Validation order and codes: no recipients `159603 ERROR_NO_RECIPIENTS`, empty subject `159602`, no content and no body text `159601`. An invalid sender or recipient address, which PHPMailer rejects, becomes `159606 ERROR_INVALID_ADDRESS` with the PHPMailer exception as previous.

`send() : self` calls `createMailer()` and hands the instance to the mailer's transport. Any `PHPMailer\Exception`, or a transport that reports failure, becomes `159604 ERROR_SEND_FAILED`, which carries the subject, the recipients and PHPMailer's `ErrorInfo` in the developer details. Success and failure are both written to the instance log (`Application_Traits_Loggable`). Failures throw, so they also land in the framework error log through `Application_Exception`'s own logging. `send()` never returns silently without sending.

**Locale independence.** The build, send and failure path makes no `t()` call: `createMailer()`, `renderPlainText()`, `send()`, its log lines, every `SystemMailException` message and developer detail raised on it, and the transport's `getLabel()` and diagnostics all use untranslated English literals. The reason is that `initLocalization()` runs after the database, session and authentication in `createEnvironment()` (`src/classes/Application/Bootstrap/Screen.php` L70–L95), and `t()` throws `LocalizationException` when no locale is selected. A translated string anywhere on this path would make the deploy callback's error mail fail in exactly the early-boot case it exists for. Only callers that run in a fully booted UI (the test screen and `TestMailSender`) translate their own texts. This matches the existing messages, which are already English literals.

`limitToRecipient(string $email) : self` restricts the mail to one configured recipient. An address that is not in the configured list throws `159605 ERROR_RECIPIENT_NOT_CONFIGURED`, so the restriction can never widen the audience. `getRecipients()` keeps its name and returns the effective list. The HCP Editor's `SystemEmailRecipientTest` uses it and is unaffected.

### 2. Plain-text rendering on the content blocks
`BaseMailContent` gains an abstract `renderPlainText() : string`, and each block renders its own text form:
- Paragraph: tags stripped, entities decoded.
- Preformatted: verbatim.
- Separator: a dashed rule.
- Button: `Label: URL`.

`SystemMail::renderPlainText()` joins the blocks with blank lines. The plain-text path does not depend on the UI layer or the driver, which is what makes the plain-text-only mode usable before the driver exists.

### 3. Transport seam
New interface `Application\SystemMails\Transport\SystemMailTransportInterface` with three methods, each with a current consumer:
- `getLabel() : string` — shown on the test screen, written to the send log and to the `ERROR_SEND_FAILED` developer details. It is an untranslated technical name, because it is read on the locale-free send path (see Locale independence in §1).
- `getDiagnostics() : array<string,string>` (setting name to value) — shown on the test screen and in the test mail. Keys are untranslated setting names for the same reason.
- `send(PHPMailer $mail) : void`, which throws `PHPMailer\Exception` on failure — used by `SystemMail::send()`.

No separate `getID()`: nothing selects a transport by identifier yet. It belongs with the deferred transport configuration, which is the first consumer that would need one.

The default implementation, `MailFunctionTransport`, calls `isMail()` and `send()`, treats a `false` return as a failure (raising an exception with `ErrorInfo`), and reports `sendmail_path` and `SMTP`/`smtp_port` from `ini_get()` as diagnostics. `SystemMailer` owns the transport: public `getTransport()` returns a lazily created instance from `protected createTransport() : SystemMailTransportInterface`, which returns `MailFunctionTransport` by default. There is no public setter, so the process-wide instance from `AppFactory::createSystemMailer()` cannot be changed at runtime by any caller. Tests use a named `SystemMailer` subclass, instantiated directly, that returns its own transport from `createTransport()`. `SystemMailer` also becomes the single source for sender and recipient configuration: `getSenderEmail()`, `getSenderName()`, and an overridable `getConfiguredRecipients()` backed by a new `AppConfig::getSystemEmailRecipients() : string[]`. `createMail()` passes `$this` into `SystemMail`.

### 4. Deployment callback
A new plain class, `Application\Bootstrap\DeployCallbackMailBuilder` (file `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php`), builds the success and error mails from a `SystemMailer`, an application name and a flag stating whether the HTML layer is available. Exception class, message and file are HTML-escaped before they go into paragraphs; previous exceptions are included recursively; host and time are included. When the flag is `false`, every mail it builds is switched to `setPlainTextOnly()`. `DeployCallbackBootstrap` uses it and passes `isset($this->driver)` as the flag, so the decision to send plain text is made by the one caller that knows the driver is missing. It resolves the application name without requiring the driver: the driver's short name when the driver is initialized, otherwise `APP_SYSTEM_NAME` when defined, otherwise a neutral fallback. The builder and the bootstrap's mail code require no selected locale either: all mail texts stay English literals, as they are today, so a failure before `initLocalization()` still produces a mail. On a mail failure it additionally writes one line to the PHP error log (`error_log()`), with the message passed as data and never as a format string. That record survives even when the framework's own log storage is what failed. The HTTP status code stays tied to the deployment result.

### 5. Developer tools screen "System mail test"
Following the DeepL test screen pattern, inside the system mailer module:
- `src/classes/Application/SystemMails/Admin/SystemMailScreenRights.php`: `SCREEN_TEST_MAIL = Application_User::RIGHT_DEVELOPER`.
- `src/classes/Application/SystemMails/Admin/SystemMailAdminURLs.php`: `testMail()` builds `devel` / `system-mail-test`, exposed via `SystemMailer::adminURL()`.
- `src/classes/Application/SystemMails/Admin/Screens/SystemMailTestDevMode.php`: `extends BaseMode implements DevelModeInterface`, `use DevelModeTrait`, `URL_NAME = 'system-mail-test'`, category `t('Tools')`, side-effect-free constructor. It shows:
  - A properties grid with the sender, the sender name, the configured recipients, and the transport label with its diagnostics. The help abstract links to Application configuration, where the constants are listed.
  - A form with a required recipient select, offering only configured recipients, and an optional note. With no recipients configured, a warning replaces the form and the sidebar button is not shown.
  - On a valid submit, a result section that never redirects:
    - Success names the recipient, the transport and the time. It states that the mail was handed to the transport, which does not prove delivery, so the inbox and spam folder have to be checked.
    - Failure is a danger section with the message, the error code, PHPMailer's error text (the previous exception) and a link to the error log.

The send-and-report logic is a plain, testable class, `Application\SystemMails\Diagnostics\TestMailSender`, returning a `TestMailResult` value object. It builds a test mail that exercises every content block type (paragraphs, a preformatted diagnostics block, a separator, and a button linking back to the screen), restricts it to the chosen recipient, sends it, and converts a `SystemMailException` into a failed result. The note is HTML-escaped.

### 6. Module documentation
`SystemMails` gets a `module-context.yaml` (id `system-mails`, related to `admin`, with the reciprocal entry in the admin module's context) and a `README.md`, so the module appears in the generated modules overview and glossary.

## Rationale

### Why the mailer throws instead of returning a status
`DeployCallbackBootstrap` already wraps sending in a try/catch that logs, and that pattern fits a thrown exception exactly. A boolean or result return would need every caller to remember to check it, and the existing caller demonstrably did not, which is how the bug stayed invisible. A thrown `SystemMailException` is logged by the framework automatically on destruct, and also reaches the instance log and, in the deploy callback, the PHP error log. The test screen needs the same information as a value, so `TestMailSender` converts the exception into a `TestMailResult` at its own boundary.

### Recommendation on a `mail()` fallback inside the framework: do not add one
- **It would fail together with the primary path.** The framework's only transport is PHPMailer in `isMail()` mode, which calls PHP `mail()` and the same `sendmail_path` MTA. A plain `mail()` fallback uses the identical transport. When PHPMailer's `mail()` call fails because the MTA is missing, misconfigured or rejecting, the fallback fails the same way. Redundancy only exists with an independent transport, such as SMTP to a relay.
- **The failures seen so far were construction bugs, not transport failures.** They are fixed at the source, and a fallback would have hidden them. The empty-body bug survived since the mailer was added precisely because nothing failed loudly. A fallback that "usually works" brings back that silence and adds a second rendering path that must be tested and kept consistent.
- **The truly different failure mode is already covered where it belongs.** When the application cannot boot at all, no framework code can run, and the HCP Editor's `deploy-callback.php` outer fallback (plain `mail()`, no application code) covers that case. Inside a booted framework the remaining risk is that the HTML layer is unusable. The plan covers that with an explicit **plain-text-only mode** (plain-text body through the same PHPMailer instance), chosen by the caller that knows the HTML layer is missing. It keeps a single transport path and never switches format silently.
- **What would change the recommendation:** a second, independent transport, for example an SMTP relay supplied by operations. The transport interface introduced here is the seam for it (see Deferred Items).

### Why HTML failures are not degraded automatically
The argument that rules out a `mail()` fallback (a fallback that "usually works" hides construction bugs) applies to the mail format too. An automatic switch to plain text inside the generic `SystemMail` would hide template bugs behind mails that still arrive, and give every consumer a second mail shape to reason about. The only known caller without an HTML layer is the deployment callback before `initDriver()`, and it can tell from `isset($this->driver)`. So the decision lives there, through the opt-in `setPlainTextOnly()`. A template that throws while the driver is available is a bug: it raises `159607` and is logged in the bootstrap log, the framework error log and the PHP error log, and the test screen shows it. The accepted trade-off is that such a bug costs the deploy callback its status mail until it is fixed, which is the same loud failure the plan wants everywhere else.

### Why the unused `Application\Mail\Mailer` is deprecated, not deleted
The class is empty and unreferenced in the framework and the HCP Editor, but it is a public class of a published Composer package, and other consumers cannot be checked. Deleting it would add an unrelated breaking change to this release for tidiness alone. A `@deprecated` tag, the convention already used in the framework (for example `src/classes/UI/Button.php`), signals the intent at no cost; removal waits for the next major version (see Deferred Items).

### Other decisions
- **Transport interface:** current consumers are the default `MailFunctionTransport` and the capturing and failing test transports. The named growth is an SMTP transport and per-application transport configuration. Without the seam, sending can only be tested by really sending mail. The interface holds only the three methods those consumers call. The transport is chosen through the overridable `createTransport()` rather than a public setter, because a setter on the process-wide mailer would be a global mutator reachable from production code with no production use today, and would force a `tearDown()` reset on every test (insight 3a74217c).
- **Plain text on the content blocks:** every block type has exactly one text form. Putting it on the type keeps the next block type self-contained instead of extending a second `instanceof` chain. HTML stays in the overridable template.
- **Recipient restriction instead of a free-form address on the test screen:** the screen cannot be used to send mail from the application's sender to arbitrary addresses, and it tests exactly the recipients the deploy callback uses.
- **`DeployCallbackMailBuilder` extraction:** `_boot()` exits, so the mail contents can only be tested outside it. The extraction is also where the escaping and driver-independence fixes become verifiable.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Failure surfacing | `send()` throws `SystemMailException` (auto-logged), the instance log records success and failure, and callers decide | (a) `send()` returns bool; (b) returns a result object; (c) log only and stay silent to callers | (a) and (b) rely on every caller checking, which is the failure mode that hid this bug. (c) keeps callers blind. Throwing matches the existing try/catch in the deploy callback and is logged by default. |
| `mail()` fallback in the framework | None. Caller-chosen plain-text-only mode through the same PHPMailer instance | (a) plain `mail()` fallback in `SystemMail::send()` on any failure; (b) fallback only in `DeployCallbackBootstrap`; (c) secondary SMTP transport | (a) and (b) use the same MTA as the primary path, so they fail together while masking bugs and doubling the rendering paths. (c) is the only real redundancy but needs infrastructure that does not exist yet, so it is deferred behind the new transport seam. |
| Message state | Plain typed properties, one PHPMailer built in `createMailer()` | Keep the constructor PHPMailer and copy fields across | Copying keeps the two-instance design that caused the bug. One build point removes the class of bug. |
| Transport configurability | Three-method `SystemMailTransportInterface`, created by `SystemMailer`'s overridable `createTransport()`; tests use a directly instantiated stub mailer | (a) hard-coded `isMail()`; (b) a protected factory method on `SystemMail` for subclasses; (c) public `setTransport()` on the shared mailer; (d) a wider interface with `getID()` and `getLabel()` | (a) cannot be tested without real sending. (b) forces subclassing the mail for every test. (c) makes the process-wide instance mutable from anywhere and needs a `tearDown()` reset in every test. (d) adds an identifier no consumer reads yet. |
| HTML rendering failure | `159607` thrown; plain text only when the caller opts in via `setPlainTextOnly()` | (a) automatic degradation to plain text inside `SystemMail`; (b) the deploy builder composes a body-text-only mail itself | (a) silently changes the mail format and hides template bugs, the masking argument used against a `mail()` fallback. (b) would duplicate the block-to-text joining that `renderPlainText()` already does. |
| Unused `Application\Mail\Mailer` stub | Mark `@deprecated`; remove in the next major version | (a) delete now; (b) leave untouched | (a) adds an unrelated breaking change for tidiness, with only one consumer checked. (b) leaves the misleading class unexplained. |
| Recipients for the test mail | Select limited to configured recipients, enforced in `SystemMail::limitToRecipient()` | (a) free-form address field; (b) always send to all recipients | (a) turns a developer screen into an open sender. (b) spams every recipient on each test and cannot isolate one mailbox. |
| Screen logic placement | Plain `TestMailSender` plus `TestMailResult`; the screen renders the result in place | Logic inside the screen with a redirect and flash message | Screens that redirect cannot be tested in CLI (insight e6ab05be). A flash message would also drop the diagnostic detail. |
| Plain-text alternative | `renderPlainText()` on each content block | (a) PHPMailer `html2text()` of the rendered template; (b) no AltBody | (a) depends on the HTML render succeeding, so it cannot serve the plain-text-only mode used before the driver exists, and it yields noisy text. (b) degrades deliverability and leaves nothing to fall back to. |
| Deploy-callback app name | Driver name, else `APP_SYSTEM_NAME`, else a neutral fallback | Always require the driver | Requiring the driver makes the error mail impossible for exactly the early-boot failures it must report. |
| Test screen location | Module-local `SystemMails/Admin/` with its own rights and URL classes | Add constants to the central `DevScreenRights` and `AppDevAdminURLs` | The DeepL helper establishes the module-local shape, which keeps the mailer module self-contained. The central classes list framework-core screens. |

## Pattern Alignment
- **Follows** the module-local devel test screen pattern of `src/classes/DeeplHelper/Admin/Screens/DeepLTestScreen.php`, `DeeplScreenRights.php`, `DeeplAdminURLs.php` (form, sidebar submit button, result section, `t('Tools')` category, help abstract linking to Application configuration).
- **Follows** automatic Developer tools registration through `DevelModeInterface` + `DevelModeTrait` (`src/classes/Application/Development/Admin/Screens/DevelArea.php`) and build-time discovery (`src/classes/Application/Admin/Index/AdminScreenIndexer.php`). No manual wiring.
- **Follows** the exception structure and per-class error code ranges (`docs/agents/project-manifest/constraints.md` §"Exception Handling"). The new codes continue the `1596xx` range of `SystemMailException`.
- **Follows** `AppConfig` typed getters over raw constants (`src/classes/Application/ConfigSettings/AppConfig.php`).
- **Follows** `Application_Traits_Loggable` for instance logging (`src/classes/Application/Traits/Loggable.php`).
- **Follows** the plain-class extraction of untestable screen logic recommended by insight e6ab05be.
- **Follows** the module context layout of `src/classes/Application/Media/module-context.yaml`.
- **Departs** from the purely template-based rendering of mail contents by adding `renderPlainText()` to the content classes. This is justified because the plain-text form must work without the UI layer. HTML rendering stays in the template, so theme overrides keep working.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Application/SystemMails/SystemMail.php` | Message state lives on a PHPMailer that is never sent; a second instance is built and sent | Promoted to step 5 | This is the root cause of the bug; fixing it means reshaping it. |
| `src/classes/Application/SystemMails/SystemMail.php` `setPreheaderText()` | Missing `toString()`; numbers or stringables raise a `TypeError` under strict types | Promoted to step 5 | One-line fix in a method the rewrite touches anyway. |
| `src/classes/Application/SystemMails/MailContents/BaseMailContent.php` | Empty marker class; all behaviour sits in an `instanceof` chain | Promoted to step 3 | The plain-text form belongs on the type and is required by the plain-text-only mode. |
| `src/classes/Application/SystemMails/SystemMailer.php` | Stateless factory; transport hard-coded in `SystemMail` | Promoted to step 4 | Adds the seam that makes sending testable and an SMTP transport possible. |
| `src/classes/Application/ConfigSettings/AppConfig.php` | Recipients are the only system-mail setting without a getter | Promoted to step 1 | Removes raw constant access from the mailer. |
| `src/themes/default/templates/system-mail/html-email.php` | Preformatted content and button URL output unescaped; malformed `use` line and indentation | Promoted to step 3 | Stack traces with `<` break the error mail's markup; the file is touched anyway. |
| `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php` | Mail building in private methods of an exiting class; depends on an uninitialized driver; exception text unescaped | Promoted to step 6 | The error mail cannot be built for early-boot failures, and the logic is untestable in place. |
| `src/classes/Application/Mail/Mailer.php` | Empty, unused `Application\Mail\Mailer` stub beside the system mailer | Promoted to step 7 (deprecation only) | It suggests a second mailer that does not exist. Deprecating it points readers to `SystemMailer` without a breaking change; the deletion itself is deferred to the next major version (Deferred Items row 3). |
| `src/classes/Application/Bootstrap/Screen.php` `$driver` typed property | Uninitialized until `initDriver()`; other subclasses may read it too early | Rejected | Changing the base bootstrap's property contract affects every bootstrap screen and is outside this plan's blast radius. The deploy callback guards with `isset()` locally. |
| `src/classes/Application/ConfigSettings/BaseConfigRegistry.php` `SYSTEM_EMAIL_RECIPIENTS = 'APP_RECIPIENTS_DEV'` | The constant name suggests DEV only but is used for all environments | Rejected | Renaming a configuration constant breaks every application's configuration for no functional gain. The docblock on the new `AppConfig` getter states that it applies to all environments. |

## Detailed Steps

1. **Configuration getter and error codes.**
   - Add `AppConfig::getSystemEmailRecipients() : array` (`string[]`) to `src/classes/Application/ConfigSettings/AppConfig.php`. It returns `ConvertHelper::explodeTrim(',', boot_constant(BaseConfigRegistry::SYSTEM_EMAIL_RECIPIENTS))`, and its docblock states that the setting applies to all environments despite the constant's name.
   - Add the following to `src/classes/Application/SystemMails/SystemMailException.php`:

     | Constant | Code |
     |---|---|
     | `ERROR_NO_RECIPIENTS` | `159603` |
     | `ERROR_SEND_FAILED` | `159604` |
     | `ERROR_RECIPIENT_NOT_CONFIGURED` | `159605` |
     | `ERROR_INVALID_ADDRESS` | `159606` |
     | `ERROR_HTML_RENDERING_FAILED` | `159607` |

2. **Transport seam** (new folder `src/classes/Application/SystemMails/Transport/`).
   - New `SystemMailTransportInterface` with `getLabel() : string`, `getDiagnostics() : array<string,string>`, `send(PHPMailer $mail) : void` (documented to throw `PHPMailer\PHPMailer\Exception`).
   - New `MailFunctionTransport`: `getLabel()` returns the untranslated literal `'PHP mail() function'` (no `t()`; see Approach §1, Locale independence); `send()` calls `$mail->isMail()` and `$mail->send()`, and throws a `PHPMailer\Exception` carrying `ErrorInfo` when `send()` returns `false`. `getDiagnostics()` returns the keys `sendmail_path`, `SMTP` and `smtp_port` with their `ini_get()` values (an unset value becomes an empty string).
   - Document on the interface that `getLabel()` and `getDiagnostics()` must not depend on a selected locale.
3. **Content blocks and template.**
   - Add abstract `renderPlainText() : string` to `MailContents/BaseMailContent.php`, and implement it in `MailParagraph` (`html_entity_decode(strip_tags())`), `MailPreformatted` (verbatim), `MailSeparator` (a dashed line) and `MailButton` (`Label: URL`).
   - In `src/themes/default/templates/system-mail/html-email.php`, escape the preformatted content and the button `href` with `htmlspecialchars()`. Paragraph content and button label stay HTML by contract, which is documented on `para()` and `button()`. Split the combined `use` line and fix the property indentation.
4. **`SystemMailer` as configuration and transport owner.** In `src/classes/Application/SystemMails/SystemMailer.php`:
   - `createMail()` returns `new SystemMail($this)`.
   - `getSenderEmail()` / `getSenderName()` delegate to `AppConfig`.
   - Public, overridable `getConfiguredRecipients() : array` delegates to `AppConfig::getSystemEmailRecipients()`.
   - Public `getTransport() : SystemMailTransportInterface` memoizes the result of `protected createTransport()`, which returns `new MailFunctionTransport()`. No public setter.
   - `adminURL() : SystemMailAdminURLs`, lazy, as in `DeeplHelper::adminURL()`.
5. **Rewrite `SystemMail`** (`src/classes/Application/SystemMails/SystemMail.php`):
   - **Construction and state:** the constructor takes `SystemMailer`. Remove the PHPMailer property and store subject, body text, preheader, contents and the restricted recipient as typed properties. `setPreheaderText()` uses `toString()`.
   - **Recipients:** add `limitToRecipient(string $email)`, which throws `ERROR_RECIPIENT_NOT_CONFIGURED` unless the address is in `getConfiguredRecipients()` (case-insensitive comparison). `getRecipients()` returns the restriction when one is set, otherwise the configured list.
   - **`createMailer() : PHPMailer`:** validate in the order recipients, subject, body. Build one `new PHPMailer(true)` with UTF-8, sender, recipients, subject and the body composition described in Approach §1. Wrap `PHPMailer\Exception` from `setFrom()` / `addAddress()` as `ERROR_INVALID_ADDRESS`. Wrap any `Throwable` from `renderHTML()` as `ERROR_HTML_RENDERING_FAILED` with the original as previous; no fallback.
   - **Plain-text rendering and mode:** add `renderPlainText() : string`, and `setPlainTextOnly(bool $enabled = true) : self` plus `isPlainTextOnly() : bool`. In plain-text-only mode `createMailer()` never calls `renderHTML()`.
   - **`send() : self`:** build, then `$this->mailer->getTransport()->send($phpMailer)`. Wrap every `PHPMailer\Exception` and transport failure as `ERROR_SEND_FAILED`, with the transport label, subject, recipients and `ErrorInfo` in the developer details. Log success (subject, recipient count, transport) and failure through `Application_Traits_Loggable` (implement `Application_Interfaces_Loggable`, `getLogIdentifier()`), passing external text only as format arguments.
   - **Locale independence:** every exception message and developer detail of codes `159601`–`159607`, and every log line on the build and send path, is an untranslated English literal. No method on this path (`createMailer()`, `renderPlainText()`, `send()`, `limitToRecipient()`, the validation) calls `t()`, directly or through a helper.
   - **Documentation:** update the class docblocks to describe the failure contract (`send()` throws; nothing is silent) and the locale-independence rule.
6. **Deployment callback.**
   - New `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php` (namespace `Application\Bootstrap`), with constructor `(SystemMailer $mailer, string $appName, bool $htmlAvailable)`:
     - `createSuccessMail() : SystemMail` includes the completion time and host.
     - `createErrorMail(Throwable $e) : SystemMail` escapes the exception class, message and file with `htmlspecialchars()`, puts the stack trace in `preformatted()`, and recurses over previous exceptions with separators.
     - When `$htmlAvailable` is `false`, both methods call `setPlainTextOnly()` on the mail they return.
     - All subjects and paragraph texts are untranslated English literals, as in the current bootstrap; the builder makes no `t()` call.
   - In `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php`:
     - Replace `sendMailError()`, `addThrowable()` and `sendMailSuccess()` with the builder plus `->send()`, constructing the builder with `isset($this->driver)` as `$htmlAvailable`.
     - Add a private `resolveAppName()`: `isset($this->driver)` gives `getAppNameShort()`; otherwise `APP_SYSTEM_NAME` when `defined(BaseConfigRegistry::SYSTEM_NAME)`; otherwise `'Application'`.
     - In the mail catch block, keep `logError()` and `convertException()->log()`, and add one `error_log()` line with the error code and message.
     - Log successful sending.
7. **Deprecate the unused stub** `src/classes/Application/Mail/Mailer.php`: add a class docblock with `@deprecated Unused; will be removed in the next major version. Use {@see \Application\SystemMails\SystemMailer} to send system mails.`, following the `@deprecated` style of `src/classes/UI/Button.php`. The class and its file stay in place.
8. **Test mail diagnostics** (new folder `src/classes/Application/SystemMails/Diagnostics/`).
   - New `TestMailResult` with private properties and getters: `isSuccess()`, `getRecipient()`, `getTransportLabel()`, `getSentAt() : DateTimeImmutable`, `getException() : ?SystemMailException`.
   - New `TestMailSender`, with constructor `(SystemMailer $mailer)` and `send(string $recipient, string $note, string $requestedBy, string $screenURL) : TestMailResult`:
     - It builds a mail with subject `t('%1$s system mail test', ...)`. The body has paragraphs naming the requester, the time and the host, the escaped optional note, a preformatted block listing the sender, the transport and its diagnostics, a separator, and a button to `$screenURL`.
     - It calls `limitToRecipient()` and `send()`, and returns a success result, or a failed result wrapping the `SystemMailException`. A recipient that is not configured is a failed result, not an uncaught exception.
9. **Admin classes and screen** (new folder `src/classes/Application/SystemMails/Admin/`).
   - `SystemMailScreenRights::SCREEN_TEST_MAIL = Application_User::RIGHT_DEVELOPER`.
   - `SystemMailAdminURLs::testMail() : AdminURLInterface` (area `DevelArea::URL_NAME`, mode `SystemMailTestDevMode::URL_NAME`).
   - `Screens/SystemMailTestDevMode`, as described in Approach §5:
     - Required right: `SystemMailScreenRights::SCREEN_TEST_MAIL`.
     - Navigation title and title: "System mail test".
     - Breadcrumb: area plus the screen, as in `DatabaseDumpDevMode`.
     - Help abstract with a link to Application configuration.
     - A properties grid of the configuration.
     - The form: recipient select with only configured recipients, required; optional note textarea.
     - Sidebar submit button, shown only when recipients exist.
     - Result section rendered in place, with a link to `AppDevAdminURLs::errorLog()` on failure.
     - No redirect, and a side-effect-free constructor.
10. **Autoload and index.** Run `composer dump-autoload`, which also regenerates `tests/application/storage/admin/sitemap.php`. Confirm that it contains `'devel.system-mail-test'` mapped to the new screen class, and keep the regenerated file in the change.
11. **Tests.** Write every test listed in the Test Plan, including the stubs and the `NoLocaleScope` helper in `tests/AppFrameworkTestClasses/Stubs/SystemMails/`. Tests never change the shared mailer from `AppFactory::createSystemMailer()`; every test that sends builds its own `TestSystemMailer` stub instance. The only test that touches process-wide state is the no-locale case, and `NoLocaleScope` restores that state in a `finally` block.
12. **Documentation.** Apply every entry in Documentation Updates. Run `composer build-docs` and confirm that it reports no `relatedModules` asymmetry warning for `system-mails` / `admin`. Commit the regenerated `docs/agents/project-manifest/modules-overview.md` and `module-glossary.md` with the feature; never commit `.context/` from the feature branch.
13. **Release preparation.**
    - Add the `changelog.md` entry. Its version is the next minor after the newest changelog entry and the newest tag at implementation time; that is `v7.9.0` today. If the Connectors line has meanwhile been released or merged as 7.9.0, take the next free minor.
    - Mark the entry `(Breaking-XS)` and include a `### Breaking Changes` section (see Documentation Updates).
    - Set `VERSION` and the `AGENTS.md` §5 "Version" row to that number.
14. **Static analysis and final tests.** Run `composer analyze` and fix new findings in touched files. Run `composer test-filter -- SystemMail`, `composer test-file -- tests/AppFrameworkTests/Admin/IndexerTests.php` and every new test file.

## Dependencies
- Step 4 depends on steps 1 and 2.
- Step 5 depends on steps 1, 3 and 4.
- Step 6 depends on step 5.
- Step 8 depends on step 5.
- Step 9 depends on steps 4 and 8.
- Step 10 depends on step 9 (and on every step that adds class files: 2, 6, 8, 9).
- Step 11 depends on steps 2, 3, 5, 6, 8 and 10.
- Step 12 depends on steps 9 and 10.
- Step 13 depends on step 12.
- Step 14 runs last.
- Step 7 is independent and can run at any point before step 14.

## Required Components
- Modified: `src/classes/Application/ConfigSettings/AppConfig.php`
- Modified: `src/classes/Application/SystemMails/SystemMailException.php`
- Modified: `src/classes/Application/SystemMails/SystemMailer.php`
- Modified: `src/classes/Application/SystemMails/SystemMail.php`
- Modified: `src/classes/Application/SystemMails/MailContents/BaseMailContent.php`, `MailParagraph.php`, `MailPreformatted.php`, `MailSeparator.php`, `MailButton.php`
- Modified: `src/themes/default/templates/system-mail/html-email.php`
- Modified: `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php`
- Modified: `tests/application/storage/admin/sitemap.php` (regenerated)
- Modified: `tests/AppFrameworkTests/SystemMail/RenderingTest.php`
- Modified: `tests/AppFrameworkTests/Admin/IndexerTests.php`
- Modified: `src/classes/Application/Admin/module-context.yaml` (reciprocal `relatedModules` entry)
- New: `src/classes/Application/SystemMails/Transport/SystemMailTransportInterface.php`
- New: `src/classes/Application/SystemMails/Transport/MailFunctionTransport.php`
- New: `src/classes/Application/SystemMails/Diagnostics/TestMailSender.php`
- New: `src/classes/Application/SystemMails/Diagnostics/TestMailResult.php`
- New: `src/classes/Application/SystemMails/Admin/SystemMailScreenRights.php`
- New: `src/classes/Application/SystemMails/Admin/SystemMailAdminURLs.php`
- New: `src/classes/Application/SystemMails/Admin/Screens/SystemMailTestDevMode.php`
- New: `src/classes/Application/SystemMails/README.md`
- New: `src/classes/Application/SystemMails/module-context.yaml`
- New: `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php`
- New: `tests/AppFrameworkTestClasses/Stubs/SystemMails/CapturingMailTransport.php`, `FailingMailTransport.php`, `TestSystemMailer.php`, `HTMLFailureSystemMail.php`, `NoLocaleScope.php`
- New: `tests/AppFrameworkTests/SystemMail/MailBuildTest.php`, `SendTest.php`, `RecipientRestrictionTest.php`, `PlainTextRenderingTest.php`, `DeployCallbackMailBuilderTest.php`, `TestMailSenderTest.php`, `MailFunctionTransportTest.php`
- Modified: `src/classes/Application/Mail/Mailer.php` (`@deprecated` docblock only)
- External: the host's MTA behind PHP `mail()` (unchanged; diagnosed, not configured, by this plan)

## Assumptions
- PHPMailer 6.x keeps public `preSend()` and `getSentMIMEMessage()`, which the capturing test transport uses to build the MIME message without sending (verified present in the installed 6.12.0).
- The framework test application keeps a non-empty `TESTS_SYSTEM_EMAIL_RECIPIENTS` (`tests/application/config/test-ui-config.php`), as `RenderingTest::test_recipientsNotEmpty` already requires.
- No consuming application calls `SystemMail::createMailer()` expecting `null` or instantiates `SystemMail` directly. Verified for the HCP Editor; other consumers are covered by the Breaking-XS changelog note.
- `SystemMailer` has no explicit constructor (`src/classes/Application/SystemMails/SystemMailer.php` L7–L13), and `AppFactory::createSystemMailer()` (`src/classes/AppFactory.php` L265–L268) memoizes one instance through `createClassInstance()` with no class-override hook. A named subclass can therefore be instantiated directly in tests without touching the factory.
- In the deploy callback, a failure before `initLocalization()` leaves no application locale selected, and `t()` then throws (`Localization::getTranslator()` → `getAppLocale()`, `LocalizationException::ERROR_NO_LOCALE_SELECTED_IN_NS`). The plan therefore covers early-boot failures from the start of `createEnvironment()`, not only from after localization, by keeping the whole send path free of `t()`.
- The localization library keeps its state in the protected statics `Localization::$selected` and `Localization::$translator` (`vendor/mistralys/application-localization/src/Localization.php` L447, L120), and offers no public way to deselect the locale (`reset()` re-selects the built-in one). The `NoLocaleScope` test helper relies on reflection over these two properties; a library upgrade that renames them breaks only that helper, loudly.

## Constraints
- PHP 8.4, `declare(strict_types=1)`, `array()` syntax, no enums, no `readonly` properties (`docs/agents/project-manifest/constraints.md`).
- New class files require `composer dump-autoload` (classmap).
- `.context/` is never committed from a feature branch.
- `DeployCallbackBootstrap` must keep the deployment's HTTP status independent of mail success.
- Log and exception developer-detail calls never use external text (exception messages, PHPMailer `ErrorInfo`, addresses) as the sprintf format string.
- The mail build, send and failure path (`SystemMail`, the content blocks' `renderPlainText()`, the transport's `getLabel()` and `getDiagnostics()`, `SystemMailException` messages, `DeployCallbackMailBuilder`, and the bootstrap's mail code) never calls `t()`. Translation is limited to the test screen and `TestMailSender`, which only run in a booted UI.

## Out of Scope
- **HCP Editor follow-up** (`/Users/smordziol/Webserver/Workspaces/hcp-editor/STABLE/hcp-editor`) — the editor has uncommitted in-progress work on exactly these files, and its dependency line can only name a released framework version. The follow-up for a later session in that repository:
  - `dev-changelog.md`, WIP `v26.2.2`:
    - The bullet "The deploy callback now falls back to a vanilla mail when the system mailer fails" does not match the code. The outer fallback only fires when bootstrapping fails; system mailer failures are caught and logged inside the framework's bootstrap. Reword it to "when the application cannot be bootstrapped".
    - The bullet naming `config/deploy-callback-email.php` should name `config/deploy-callback-mail.php`.
    - Add "Dependencies: Updated framework to vX.Y.Z" and a line noting that the system status mails now actually send, plus the new "System mail test" developer screen.
  - `deploy-callback.php` needs no code change. Its docblock ("sends its own status emails via the system mailer") becomes accurate with this plan, and its outer fallback stays the right tool for boot failures.
  - `tests/MailEditorTests/System/SystemEmailRecipientTest.php` keeps working unchanged.
- **SMTP or any second transport** — needs relay infrastructure and credentials that do not exist yet. Deferred behind the new transport interface.
- **Renaming `APP_RECIPIENTS_DEV`** — breaks every application's configuration for no functional gain (see Structural Improvements).
- **HTML preview of the test mail on the screen** — not requested. The mail itself is the test artefact, and `RenderingTest` covers the HTML rendering.
- **Hardening `Application_Bootstrap_Screen::$driver` for all bootstraps** — affects every bootstrap screen, outside this plan's blast radius (see Structural Improvements).
- **Configuring or repairing the DEV host's MTA** — an operations matter outside the codebase. The test screen's diagnostics make it visible.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Release the framework: tag the version from step 13 and push the tag | After the run | Releases and tags belong to the user; no agent publishes the package. |
| 2 | Raise the HCP Editor's framework dependency to the new release, or switch it to DEV mode (`composer switch-dev`) to verify against this checkout first | After the run | Changing a consumer's version constraint and switching its Composer mode is the user's call, and the editor has uncommitted in-progress work. |
| 3 | On the HCP Editor DEV host, open Developer tools > System mail test and send a test mail to your own configured address. If the screen reports success but no mail arrives, have operations check the host's MTA (`sendmail_path` is shown on the screen) | After the run | Requires access to the DEV host, a real mailbox, and possibly operations staff. |
| 4 | Start an agent session in the HCP Editor to apply the follow-up listed under Out of Scope (changelog corrections and dependency line) | After the run | It is a separate repository with the user's uncommitted work, and the dependency line needs the released version number. |

## Acceptance Criteria

- AC-01: A mail built with a subject and content blocks produces a single PHPMailer instance whose `Subject` equals the subject, whose `Body` is the rendered HTML containing the content, whose `AltBody` is non-empty plain text, and whose `CharSet` is UTF-8.
- AC-02: A mail with only `setBodyText()` is sent as a plain-text mail whose `Body` is that text.
- AC-03: An explicitly set body text is used as `AltBody` for an HTML mail instead of the generated plain text.
- AC-04: `send()` hands the built mail to the mailer's transport, and the captured MIME message contains the subject and the content text.
- AC-05: A transport failure makes `send()` throw `SystemMailException` with code `159604`, carrying the transport's exception as previous.
- AC-06: With no configured recipients, `createMailer()` and `send()` throw `SystemMailException` with code `159603`; nothing returns silently.
- AC-07: `limitToRecipient()` accepts only configured recipients (case-insensitive) and narrows `getRecipients()` to that address; any other address throws `159605`.
- AC-08: An invalid sender or recipient address throws `159606`.
- AC-09: When HTML rendering throws, `createMailer()` and `send()` throw `SystemMailException` with code `159607`, carrying the original error as previous, and nothing is sent. With `setPlainTextOnly()`, a mail with content blocks is built and sent as plain text (`Body` = `renderPlainText()`) without `renderHTML()` being called.
- AC-10: Each content block type renders its plain-text form (paragraph without tags, verbatim preformatted text, separator line, `Label: URL` button).
- AC-11: Preformatted content and button URLs are HTML-escaped in the rendered HTML mail.
- AC-12: `setPreheaderText()` accepts strings, numbers and stringable objects.
- AC-13: `DeployCallbackMailBuilder` builds a success mail and an error mail. The error mail contains the escaped exception message and class, the stack trace, and every previous exception. Building them needs no driver. With `$htmlAvailable = false`, both mails are plain-text-only.
- AC-14: `DeployCallbackBootstrap` uses the builder, passes `isset($this->driver)` as `$htmlAvailable`, resolves the application name without an initialized driver or a selected locale, and on mail failure still logs to the bootstrap log, the framework error log and the PHP error log, while the HTTP status still reflects only the deployment.
- AC-15: `TestMailSender` sends a test mail containing every content block type to exactly the chosen configured recipient, and returns a successful `TestMailResult`. A transport failure or an unconfigured recipient yields a failed result carrying the `SystemMailException`, without throwing.
- AC-16: The "System mail test" screen is registered in Developer tools under "Tools" automatically (admin screen index maps `devel.system-mail-test` to `SystemMailTestDevMode`) and requires `Application_User::RIGHT_DEVELOPER`.
- AC-17: The screen shows sender, recipients and transport diagnostics, and offers only configured recipients. With no recipients it shows a warning instead of the form. After a submit it renders the result in place, including the error code, PHPMailer's error text and a link to the error log on failure.
- AC-18: `AppConfig::getSystemEmailRecipients()` returns the trimmed, non-empty recipient addresses, and `SystemMailer` is the only reader of the recipient configuration inside the module.
- AC-19: `Application\Mail\Mailer` carries a `@deprecated` docblock pointing to `SystemMailer`, and is otherwise unchanged.
- AC-20: `changelog.md`, `VERSION` and `AGENTS.md` §5 state the same new version. The changelog entry is marked `(Breaking-XS)` with a Breaking Changes section. The `system-mails` module appears in the regenerated modules overview without relation warnings, and `constraints.md` documents the system mail failure contract.
- AC-21: `composer analyze` reports no new findings in touched files, and all existing and new SystemMail, Admin indexer and deploy-callback mail tests pass.
- AC-22: `SystemMailer` exposes no public method that replaces its transport. Its transport is chosen only through the overridable `createTransport()`, and no test changes the shared instance returned by `AppFactory::createSystemMailer()`.
- AC-23: `MailFunctionTransport::send()` turns a `false` return from `PHPMailer::send()` into a `PHPMailer\Exception` whose message carries `ErrorInfo`; `getDiagnostics()` returns exactly the keys `sendmail_path`, `SMTP` and `smtp_port`; `getLabel()` returns the untranslated `'PHP mail() function'`.
- AC-24: With no application locale selected, `DeployCallbackMailBuilder` builds the plain-text error mail and `send()` hands it to the transport without error, and a transport failure in the same state still throws `SystemMailException` `159604` rather than a `LocalizationException`. No `t()` call exists on the build, send and failure path listed under Constraints.

## Testing Strategy
Building and sending are tested without real mail delivery. A capturing transport uses PHPMailer's `preSend()` and `getSentMIMEMessage()` to produce the exact MIME message that would be handed over, and a failing transport throws a `PHPMailer\Exception`. Every sending test uses one named `SystemMailer` subclass, `TestSystemMailer`, instantiated directly with its transport and, optionally, its recipient list; this covers configuration edge cases that cannot be produced through boot constants (no recipients, invalid addresses) without changing the shared factory instance. The HTML rendering failure uses a named `SystemMail` subclass whose `renderHTML()` throws. The deploy callback's mail content is tested through the extracted builder, and the test screen's behaviour through `TestMailSender`. The screen's registration is tested through the admin screen index. The screen's rendering itself stays unautomated, like other devel screens (insight e6ab05be), and is verified manually on DEV (Human Actions row 3). No test changes the shared `SystemMailer` instance, so no `tearDown()` reset is needed. The early-boot case without a selected locale is reproduced by the `NoLocaleScope` helper, which clears and restores the localization state around a single callback. `MailFunctionTransport` is tested without sending real mail, through a PHPMailer instance whose `preSend()` fails.

## Test Plan
- `tests/AppFrameworkTestClasses/Stubs/SystemMails/CapturingMailTransport.php` — stub: records `preSend()` + `getSentMIMEMessage()` and the PHPMailer instance — supports AC-04, AC-09, AC-15
- `tests/AppFrameworkTestClasses/Stubs/SystemMails/FailingMailTransport.php` — stub: throws `PHPMailer\Exception('Simulated transport failure')` — supports AC-05, AC-15
- `tests/AppFrameworkTestClasses/Stubs/SystemMails/TestSystemMailer.php` — stub: `SystemMailer` subclass with constructor `(SystemMailTransportInterface $transport, ?array $recipients = null)`; `createTransport()` returns the given transport, `getConfiguredRecipients()` returns the given list or, when `null`, the parent's configured list. Instantiated directly, never registered in `AppFactory` — supports AC-04 to AC-09, AC-13, AC-15, AC-22
- `tests/AppFrameworkTestClasses/Stubs/SystemMails/HTMLFailureSystemMail.php` — stub: `SystemMail` subclass, constructed directly with a `TestSystemMailer`, whose `renderHTML()` throws — supports AC-09
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php`
  - `test_htmlMailCarriesSubjectBodyAndAltBody` — AC-01
  - `test_plainTextOnlyMail` — AC-02
  - `test_explicitBodyTextIsUsedAsAltBody` — AC-03
  - `test_invalidRecipientAddressThrows` (a `TestSystemMailer` with recipients `array('not-an-address')`; expects code `159606`) — AC-08
  - `test_htmlRenderingFailureThrows` (`HTMLFailureSystemMail::createMailer()` throws code `159607` with the original error as previous) — AC-09
  - `test_plainTextOnlyModeSkipsHTML` (`HTMLFailureSystemMail` with content blocks and `setPlainTextOnly()` builds without throwing; `Body` equals `renderPlainText()`, `ContentType` is `text/plain`) — AC-09
- `tests/AppFrameworkTests/SystemMail/SendTest.php`
  - `test_sendHandsMailToTransport` (captured MIME contains the subject and the paragraph text) — AC-04
  - `test_transportFailureThrowsSendFailed` (code `159604`, previous is `PHPMailer\Exception`) — AC-05
  - `test_noRecipientsThrows` for both `createMailer()` and `send()` (a `TestSystemMailer` with recipients `array()`; code `159603`) — AC-06
  - `test_htmlRenderingFailureSendsNothing` (`send()` throws `159607`; the capturing transport recorded no mail) — AC-09
  - `test_sharedMailerIsNotMutable` (reflection: no public method of `SystemMailer` takes a `SystemMailTransportInterface` parameter; `createTransport()` is protected; the transport of `AppFactory::createSystemMailer()` is a `MailFunctionTransport` after the other send tests ran) — AC-22
- `tests/AppFrameworkTests/SystemMail/RecipientRestrictionTest.php`
  - `test_limitToConfiguredRecipient`
  - `test_limitIsCaseInsensitive`
  - `test_unconfiguredRecipientThrows` (code `159605`)
  - All three cover AC-07.
- `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php`
  - `test_paragraphStripsTags`, `test_preformattedVerbatim`, `test_separatorLine`, `test_buttonLabelAndURL`, `test_mailJoinsBlocks` — AC-10
- `tests/AppFrameworkTests/SystemMail/RenderingTest.php` (modified):
  - `test_preformattedIsEscaped` — AC-11
  - `test_buttonURLIsEscaped` — AC-11
  - `test_preheaderAcceptsNumbersAndStringables` — AC-12
  - `test_createMailerInstance` updated to assert the returned instance's subject, now that the return type is non-nullable — AC-01
- `tests/AppFrameworkTests/SystemMail/DeployCallbackMailBuilderTest.php`
  - `test_successMailContainsAppNameAndTime`
  - `test_errorMailEscapesExceptionMessage` (a message with `<script>` appears escaped)
  - `test_errorMailIncludesPreviousExceptions`
  - `test_buildsWithoutDriver` (constructed with a plain string app name, a `TestSystemMailer` and `$htmlAvailable = true`)
  - `test_noHTMLLayerYieldsPlainTextMails` (with `$htmlAvailable = false`, both mails report `isPlainTextOnly()` and `createMailer()` produces a plain-text `Body` containing the exception message)
  - All five cover AC-13.
  - `test_errorMailSendsWithoutSelectedLocale` (inside `NoLocaleScope`: first asserts that `t('x')` throws `LocalizationException`, proving the precondition; then builds the error mail with `$htmlAvailable = false`, sends it through a `TestSystemMailer` with a `CapturingMailTransport`, and asserts one captured mail containing the exception message) — AC-24
  - `test_sendFailureWithoutSelectedLocaleThrowsSendFailed` (inside `NoLocaleScope`, with a `FailingMailTransport`: `send()` throws `SystemMailException` code `159604`, not a `LocalizationException`) — AC-24
- `tests/AppFrameworkTestClasses/Stubs/SystemMails/NoLocaleScope.php` — helper: `static run(callable $callback) : mixed` saves `Localization::$selected` and `Localization::$translator` through reflection (recording whether `$translator` was initialized), sets them to `array()` and `null`, runs the callback, and restores both in a `finally` block, so no state leaks into later tests (insight 3a74217c) — supports AC-24
- `tests/AppFrameworkTests/SystemMail/MailFunctionTransportTest.php`
  - `test_falseReturnBecomesException` (passes a `new PHPMailer(false)` with no recipient, so `preSend()` fails and `send()` returns `false` before `mail()` is reached; expects a `PHPMailer\Exception` whose message contains the instance's `ErrorInfo`) — AC-23
  - `test_diagnosticsReportIniSettings` (keys are exactly `sendmail_path`, `SMTP`, `smtp_port`; values are strings) — AC-23
  - `test_labelIsUntranslatedLiteral` (`getLabel() === 'PHP mail() function'`) — AC-23
- Locale independence of the remaining path (AC-24, second sentence) — verified by code review: a grep for `t(` over `src/classes/Application/SystemMails/` outside `Admin/` and `Diagnostics/`, over `DeployCallbackMailBuilder.php` and over the mail code of `DeployCallbackBootstrap.php` finds no call.
- `tests/AppFrameworkTests/SystemMail/TestMailSenderTest.php`
  - `test_sendsToChosenRecipientOnly` (captured recipients equal the chosen one; the MIME message contains paragraph, preformatted, separator and button content) — AC-15
  - `test_transportFailureYieldsFailedResult` — AC-15
  - `test_unconfiguredRecipientYieldsFailedResult` — AC-15
  - `test_noteIsEscaped` — AC-15
- `tests/AppFrameworkTests/Admin/IndexerTests.php` (modified):
  - `test_systemMailTestScreenIsIndexed` asserts `AdminScreenIndex::getInstance()->getClassByURLPath('devel.system-mail-test') === SystemMailTestDevMode::class` — AC-16
  - `test_systemMailTestScreenRequiresDeveloperRight` asserts that `SystemMailTestDevMode` implements `DevelModeInterface` and that `SystemMailScreenRights::SCREEN_TEST_MAIL === Application_User::RIGHT_DEVELOPER`. The screen's `getRequiredRight()` returning that constant is checked in code review — AC-16
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php::test_configuredRecipientsComeFromAppConfig` asserts that `SystemMailer::getConfiguredRecipients()` equals `AppConfig::getSystemEmailRecipients()` and is non-empty in the test application — AC-18
- `DeployCallbackBootstrap` wiring (AC-14) — verified by code review against the builder tests (the bootstrap exits and cannot be unit-tested). Also by a manual call of the test application's `tests/application/deploy-callback.php?enable-output=yes` with a local mail setup, recorded in the WP notes.
- Screen rendering (AC-17) — verified manually in the framework test application (Developer tools > System mail test, with and without a configured recipient) and on the HCP Editor DEV host (Human Actions row 3).
- Deprecation check (AC-19) — verified by code review: the docblock of `src/classes/Application/Mail/Mailer.php` carries the `@deprecated` tag naming `SystemMailer`, and the class body is unchanged.
- Docs and version (AC-20) — the reviewer checks `changelog.md`, `VERSION` and `AGENTS.md` §5 for equality and the `composer build-docs` output for relation warnings.
- Static analysis and regression (AC-21) — `composer analyze`, `composer test-filter -- SystemMail`, `composer test-file -- tests/AppFrameworkTests/Admin/IndexerTests.php`.

## Documentation Updates
- `src/classes/Application/SystemMails/README.md` (new) — module overview:
  - Purpose and the sending flow (`SystemMailer` → `SystemMail` → transport).
  - The content block types and that paragraph and button label take HTML.
  - The failure contract: `send()` throws `SystemMailException`, with the code table `159601`–`159607`.
  - The opt-in plain-text-only mode, and that HTML rendering failures throw instead of degrading.
  - Locale independence: the build and send path, exception messages and transport labels are untranslated, so mails can be sent before localization is initialized; custom transports and content blocks must follow the same rule.
  - The transport interface, and that the transport is chosen by overriding `SystemMailer::createTransport()` (tests do this with a directly instantiated subclass).
  - The recipient configuration (`APP_RECIPIENTS_DEV`, all environments).
  - The "System mail test" developer screen.
  - Why there is no `mail()` fallback (short form of the Rationale).
- `src/classes/Application/SystemMails/module-context.yaml` (new) — following `src/classes/Application/Media/module-context.yaml`:
  - `moduleMetaData`: `id: system-mails`, label, description, keywords (`SystemMailer`, `SystemMail`, `SystemMailTransportInterface`, `MailFunctionTransport`, `TestMailSender`, `SystemMailTestDevMode`, `APP_RECIPIENTS_DEV`, `SystemMailException` 1596xx), `relatedModules: ["admin"]`.
  - Documents: overview (README), core architecture (public API of `./`, `./MailContents`, `./Transport`, `./Diagnostics`), file structure.
- `src/classes/Application/Admin/module-context.yaml` — add `system-mails` to `relatedModules` (reciprocal).
- `docs/agents/project-manifest/constraints.md` — new section "System Mails":
  - Send through `AppFactory::createSystemMailer()`.
  - `send()` throws `SystemMailException` and callers that must not fail wrap it and log it.
  - No silent returns.
  - No `mail()` fallback in framework code; boot-failure fallbacks belong to the application's dispatcher.
  - No automatic format fallback: a caller without an HTML layer opts into `setPlainTextOnly()`; HTML rendering failures throw `159607`.
  - No `t()` on the build, send and failure path (mail, content blocks' plain text, transports, `SystemMailException` messages, deploy-callback mail builder): it must work before `initLocalization()`.
  - Tests never change the shared mailer from `AppFactory`; they instantiate a `SystemMailer` subclass that overrides `createTransport()`.
- `docs/agents/project-manifest/testing.md` — under the test classes description, add the `Stubs/SystemMails/` doubles (capturing and failing transport, `TestSystemMailer`, `HTMLFailureSystemMail`, and the `NoLocaleScope` helper for code that must run before localization) and the rule that sending tests use a directly instantiated `TestSystemMailer` instead of the shared factory instance.
- `docs/agents/folder-structure.md` L122 — extend the `SystemMails` line: "Framework system emails (status mails such as the deployment callback), their transport and the System mail test developer screen."
- `docs/agents/project-manifest/modules-overview.md`, `docs/agents/project-manifest/module-glossary.md` — regenerated by `composer build-docs` (step 12).
- `changelog.md` — new top entry, proposed `## v7.9.0 - Working System Mails & Mail Test Screen (Breaking-XS)`, in house style:
  - Bold lead: "System mails, such as the deployment callback's status mails, are now actually sent, and send failures are reported instead of being silently dropped."
  - Bullets:
    - SystemMails: Fixed subject and body never reaching the sent mail.
    - SystemMails: Mails now carry an HTML body and a plain-text alternative.
    - SystemMails: Send failures throw `SystemMailException` (159603–159607) and are logged.
    - SystemMails: Added an opt-in plain-text-only mode for callers without an HTML layer.
    - SystemMails: Sending goes through a transport interface; override `SystemMailer::createTransport()` to replace it.
    - Mail: Deprecated the unused `Application\Mail\Mailer` class.
    - SystemMails: Preformatted content and button URLs are escaped.
    - Deployment: The error mail is built even when the failure occurred before the driver was available.
    - Deployment: Mail failures are also written to the PHP error log.
    - Developer tools: Added the System mail test screen.
    - Config: Added `AppConfig::getSystemEmailRecipients()`.
    - Docs: Added the System Mails module documentation.
  - `### Breaking Changes`:
    - `SystemMail::createMailer()` now returns `PHPMailer` (not nullable) and throws when there are no recipients.
    - `SystemMail::send()` throws on failure instead of returning silently.
    - `SystemMail`'s constructor requires the `SystemMailer`; use `SystemMailer::createMail()`.
    - Custom content blocks extending `BaseMailContent` must implement `renderPlainText()`.
- `VERSION` — the new version (step 13).
- `AGENTS.md` §5 "Project Stats" — "Version" row set to the new version (currently stale at 7.7.0).

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | SMTP transport (or other independent transport) with application-level configuration | Planning (fallback question) | Needs an SMTP relay and credentials that do not exist. Without them it is speculative. | It is the only fallback that adds real redundancy. Implement it as a second `SystemMailTransportInterface` and, if wanted, a failover transport composed of two transports. Selecting it per application needs a configuration-driven `createTransport()` (for example a transport ID setting read through `AppConfig`), since `AppFactory::createSystemMailer()` has no class-override hook; a transport identifier on the interface belongs with that work. |
| 3 | Remove `Application\Mail\Mailer` | Design review (Decision 11) | Deleting a public class of a published package is a breaking change unrelated to this repair; it is deprecated in step 7 instead. | Remove it in the next major version release. |
| 2 | Automated rendering test for `SystemMailTestDevMode` | Testing Strategy | Admin screens are not testable in CLI with the current harness (insight e6ab05be). | Reconsider when a screen-rendering test harness exists. |

## Risks & Mitigations
| Risk | Mitigation |
|------|------------|
| **Mail now goes out where it never did before** (every deployment sends to all configured recipients) | This is the intended behaviour. The test screen lets developers verify the recipient list first. The changelog bold lead states it plainly. |
| **`mail()` returns true but the MTA drops the message** | The screen states that "handed to the transport" is not delivery, and shows `sendmail_path`. Human Actions row 3 covers the DEV host check. |
| **Breaking change for consumers relying on silent `send()` or nullable `createMailer()`** | The only known consumer path is `DeployCallbackBootstrap`, already wrapped in try/catch. It is recorded as Breaking-XS with migration notes. |
| **Version collision with the Connectors line targeting 7.9.0** | Step 13 picks the next free minor at implementation time against both the newest tag and the newest changelog entry. |
| **Shared `SystemMailer` state leaks between tests** | `SystemMailer` has no public transport setter, and tests use a directly instantiated `TestSystemMailer`. AC-22 and `test_sharedMailerIsNotMutable` guard it; the rule is documented in `testing.md`. |
| **A template bug with the driver available costs the deploy callback its status mail** | Accepted, deliberately: the failure throws `159607` and is logged in the bootstrap log, the framework error log and the PHP error log, and the test screen reproduces it. Silent degradation would hide the bug instead. |
| **The error mail fails in early boot because no locale is selected yet** (`initLocalization()` runs after database, session and authentication; `t()` then throws) | The whole build, send and failure path is kept free of `t()` (Constraints, Step 2, Step 5, Step 6). `test_errorMailSendsWithoutSelectedLocale` and `test_sendFailureWithoutSelectedLocaleThrowsSendFailed` run the path with the locale cleared, and code review greps the path for `t(` (AC-24). |
| **`NoLocaleScope` leaks a cleared locale into later tests** | It restores both statics in a `finally` block, and the precondition assertion inside the scope makes a broken helper visible. |
| **A real driver-less failure path is missed by `isset($this->driver)`** | The flag is the same check the bootstrap already relies on for the application name; `test_noHTMLLayerYieldsPlainTextMails` covers the builder side, and AC-14's manual run of the test application's deploy callback covers the wiring. |
| **Theme overrides of the system mail template miss the new escaping** | The escaping is in the framework template only. Overriding themes keep their own output. The changelog bullet names the change so override authors can mirror it. |
| **Log or exception text containing `%` breaks sprintf-based logging** | External text is only ever passed as a format argument (constraint, reviewed in code review). |

## Recommended Workflow
- **Workflow:** ledger
- **Rationale:** The plan spans a core bug fix with breaking signature changes, a new transport abstraction, bootstrap changes, a new admin screen and module documentation across about nine distinct work packages, which benefit from formal QA, security review (outbound mail, escaping, access control) and code review.
