
# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.7.0

## Prior Project Context
- This is rework 1 of `2026-12-10-system-mailer-repair`. Its plan deprecated `Application\Mail\Mailer` (step 7, AC-19) and deferred the deletion to the next major version (Deferred Items row 3), because deleting a public class would add an unrelated breaking change to the release.
- That release, v7.9.0, is still unreleased (changelog marked **WIP; UNRELEASED**) and already labelled Breaking-XS. The deprecation was never published, so removing the class in the same release adds no new kind of break, and the deprecation entry is replaced rather than shipped.
- Strategic vision (mid-term): better test coverage and stricter typing. The coverage items and the recipient type guard below serve both.
- Insight bddd007a (fixes applied to one copy of duplicated logic miss the other copies) applies to the module's escaping: two identical private `escape()` helpers plus a second, weaker call shape in the template. The plan consolidates them into one definition; see Structural Improvements.

## Summary
This rework plan addresses the actionable items of `docs/agents/plans/2026-12-10-system-mailer-repair/synthesis.md`. It removes the deprecated `Application\Mail\Mailer` stub (the HCP Editor does not reference it, so no Editor-side change is needed), removes the unused `SystemMail::getSystemMailer()`, normalizes control characters and Unicode line separators in mail subjects, gives the module one escaping helper and uses it for the subject and preheader in the HTML template, keeps paragraph line breaks in the plain-text alternative, hardens and tests the recipient configuration getter, and makes the deployment callback's app name resolution testable without widening its public signature. Everything lands in the still-unreleased v7.9.0.

## Architectural Context
- **System mail module** (`src/classes/Application/SystemMails/`): `SystemMailer` creates `SystemMail` instances, owns sender, recipients and transport. `SystemMail` holds subject, preheader and content blocks (`MailContents/`), builds one `PHPMailer` in `createMailer()` and sends it in `send()`, logging the subject as a format argument and throwing `SystemMailException` on failure.
- **HTML layout**: `src/themes/default/templates/system-mail/html-email.php` (`template_default_system_mail_html_email`) renders the subject into `<title>`, the preheader into a hidden span, and each content block. Paragraph text and button labels are HTML by contract; preformatted text and button URLs are escaped with `htmlspecialchars($x, ENT_QUOTES)`.
- **Escaping**: `Diagnostics/TestMailSender.php` and `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php` each carry an identical private `escape()` (`htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) used to embed plain text in `para()` HTML. No shared helper exists in `src/`.
- **Plain text**: every `BaseMailContent` implements `renderPlainText()`; `MailParagraph` strips tags and decodes entities.
- **Recipients**: `AppConfig::getSystemEmailRecipients()` (`src/classes/Application/ConfigSettings/AppConfig.php`) parses the `APP_RECIPIENTS_DEV` boot constant; `SystemMailer::getConfiguredRecipients()` is its only reader in the module.
- **Deployment callback**: `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php` resolves the app name in a private method and hands it to `DeployCallbackMailBuilder` (same folder, non-final), a plain class built for CLI testing because `_boot()` exits.
- **Legacy stub**: `src/classes/Application/Mail/Mailer.php`, an empty class, the only file in its folder; classmap autoloading.
- **Tests**: `tests/AppFrameworkTests/SystemMail/` (8 files), using the stubs in `tests/AppFrameworkTestClasses/Stubs/SystemMails/` (classmapped via `autoload-dev`). `HTMLFailureSystemMail` there shows the module's pattern of reaching a hard branch through a subclass that overrides one method.

## Approach / Architecture
1. **Remove the stub** and its empty folder, refresh the classmap, and replace the changelog's deprecation line with a removal line plus a Breaking Changes entry.
2. **Tighten `SystemMail`**: drop `getSystemMailer()`; add a public static `escapeText()` as the module's single escaping definition; make `setSubject()` collapse every run of control characters (C0, DEL, C1) and Unicode line/paragraph separators into one space and trim, falling back to the byte-wise ASCII class when the subject is not valid UTF-8. Normalizing at the setter means every consumer — PHPMailer header, log lines, exception details, HTML `<title>` — receives the same single-line value, rather than each consumer sanitizing on its own.
3. **Escape plain-text fields in the template** through `SystemMail::escapeText()`: subject and preheader are plain text by contract. The template's two existing escapes (button URL, preformatted text) switch to the same helper, so the file holds one escaping shape. The unused `$content` parameter of `renderSeparator()` goes.
4. **Keep paragraph line breaks**: `MailParagraph::renderPlainText()` turns `<br>` into a newline and a closing `</p>` into a blank line before stripping tags, then collapses runs of more than one blank line and trims.
5. **Harden the recipient getter**: a non-string setting value yields an empty list, so an unconfigured application reaches `ERROR_NO_RECIPIENTS` instead of a `TypeError`.
6. **Make the app name testable**: the fallback chain moves into a public static `DeployCallbackMailBuilder::resolveAppName(?string $driverAppName) : string`. It reads the constant name through `static::getSystemNameConstant()`, a protected static method returning `BaseConfigRegistry::SYSTEM_NAME`. A test stub subclass overrides that one method to name an undefined constant and so reaches the final `'Application'` fallback. The public signature carries no test-only parameter.
7. **Consolidate the callers' escaping**: `TestMailSender` and `DeployCallbackMailBuilder` call `SystemMail::escapeText()` and lose their private `escape()` copies.
8. **Tests and documentation** for each change.

## Rationale
- **Removing the stub now** is cheaper than in the next major version: v7.9.0 is unreleased and already Breaking-XS, so the removal rides on an existing breaking release, and the deprecation never has to be published, read, and then retracted. The user confirmed the removal assuming the HCP Editor does not use the class; research confirmed no reference in the Editor or any other workspace repository.
- **Normalize the subject at the setter, not at the log call**: the synthesis suggested collapsing control characters in `send()`. The subject also reaches the `SystemMailException` developer details and the HTML `<title>`, so a fix in `send()` would leave the other paths raw. A subject is a single-line header field, so no caller loses meaning.
- **Unicode-aware character class with an ASCII fallback**: the subject feeds log lines, where U+2028/U+2029 and C1 controls (U+0085 NEL among them) break lines just as CR/LF do. PHPMailer already guards header injection, so this is log hygiene, but the wider class costs one pattern. The `u` modifier makes `preg_replace()` return `null` on invalid UTF-8, and subjects are often built from exception messages that may carry arbitrary bytes; the fallback to the byte-wise ASCII class keeps CR/LF collapse guaranteed in that case instead of losing the subject or throwing.
- **One escaping helper on `SystemMail`**: with the subject and preheader escaped, the module would hold six escaping sites in two shapes (two private copies with `ENT_SUBSTITUTE` and charset, two template calls without). The previous revision's own revisit trigger ("a third copy") is met once template call sites are counted, and they must be: a template call with a weaker flag set is exactly the divergent copy insight bddd007a warns about. `SystemMail` is the right home because every caller escapes text in order to embed it in `SystemMail` content (`para()`, button labels, the layout), the class is already a dependency of all three, and it is locale- and driver-independent, which the deployment builder requires. Current consumers: the template, `TestMailSender`, `DeployCallbackMailBuilder`; growth: every application building a system mail from external text needs the same call.
- **`resolveAppName()` on the builder** rather than a new class: the builder is the name's only consumer and already documents its driver independence; a dedicated class would hold one method.
- **Protected static seam instead of a test-only parameter**: the test application defines the system name constant, so the `'Application'` branch — the early-boot case the mail exists for — is unreachable without a seam. A second public parameter would widen the API for coverage alone. A protected static override follows the module's existing stub pattern (`HTMLFailureSystemMail`), keeps the public signature to the one argument the bootstrap needs, and costs one three-line method.
- **Recipient guard returns an empty list** rather than throwing: `SystemMail::createMailer()` already owns the "no recipients" failure with a specific error code, so the getter only needs to stop crashing before it.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Stub fate | Delete in v7.9.0 | (a) keep deprecated until next major; (b) delete in v8.0.0 | v7.9.0 is unreleased and already breaking; publishing a deprecation only to remove it later doubles the churn for consumers. |
| Subject normalization point | Collapse in `setSubject()` | (a) collapse only in `send()` log calls; (b) reject with an exception | (a) misses exception details and the template; (b) turns a cosmetic defect into a send failure for callers building subjects from exception messages. |
| Subject character class | `/[\p{Cc}\x{2028}\x{2029}]+/u`, falling back to `/[\x00-\x1F\x7F]+/` when the `u` pattern returns `null` | (a) ASCII-only class, limit documented; (b) `u` pattern alone | (a) lets C1 controls and Unicode line separators split log lines; (b) loses the subject or needs an exception on invalid UTF-8, a likely input from exception messages. The fallback keeps CR/LF collapse unconditional. |
| Subject/preheader in template | Escape both | (a) escape subject only; (b) document both as HTML; (c) escape in the getters | The preheader is inbox preview text, which cannot render markup; (b) would invite markup that clients show literally; (c) would put HTML into the mail header and log lines. |
| Escaping definition | Public static `SystemMail::escapeText()` used by the template and both callers | (a) keep both private helpers, inline calls in the template; (b) inline `htmlspecialchars` everywhere, delete the helpers; (c) a new `MailEscape` class | (a) and (b) leave six sites with no single definition and two flag sets; (c) adds a one-method class when the class every caller already depends on is the natural home. |
| App name testability | Static `resolveAppName(?string)` reading the constant name from an overridable protected static method | (a) public constant-name parameter; (b) builder constructor takes `?string` and resolves internally; (c) new `DeployCallbackAppName` class; (d) leave the last branch untested | (a) widens the public API for a test; (b) changes a constructor existing tests use and still cannot reach `'Application'` while the constant is defined; (c) adds a one-method class with one consumer; (d) leaves the early-boot fallback, the case the mail exists for, unverified. |
| Recipient getter on missing setting | Return `array()` | (a) throw a config exception; (b) register a default `''` setting | (a) duplicates `ERROR_NO_RECIPIENTS`; (b) changes bootstrap setting registration for one getter, a wider change than the defect. |

## Pattern Alignment
- Follows classmap autoload refresh after file changes — `AGENTS.md` §2/§4 (also for the new test stub, classmapped through `autoload-dev` in `composer.json`).
- Follows the module's stronger escaping call shape `htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` — `src/classes/Application/SystemMails/Diagnostics/TestMailSender.php` — now defined once in `SystemMail::escapeText()`; the template's weaker `ENT_QUOTES`-only calls (`html-email.php` L185, L200) are aligned to it.
- Follows "exit-calling logic lives in plain classes" — `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php`.
- Follows "reach a hard branch through a stub subclass overriding one method" — `tests/AppFrameworkTestClasses/Stubs/SystemMails/HTMLFailureSystemMail.php`.
- Follows "external text only as log format arguments, no `t()` on the send path" — `src/classes/Application/SystemMails/SystemMail.php` class docblock.
- Follows `array()` syntax (hard project rule, `AGENTS.md` §4).
- Departure: none.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Application/Mail/Mailer.php` | Empty deprecated stub suggesting a second mailer | Promoted to step 1 | User request; no consumer in the workspace; rides on the unreleased breaking release. |
| `src/classes/Application/SystemMails/SystemMail.php` `getSystemMailer()` | Unused public accessor, never released | Promoted to step 2 | Removing unreleased public surface is free now and a breaking change later. |
| `src/themes/default/templates/system-mail/html-email.php` `renderSeparator()` | Unused `$content` parameter | Promoted to step 3 | Private method; trivial cleanup inside a file the plan already edits. |
| `src/themes/default/templates/system-mail/html-email.php` L185, L200 | Escapes with `ENT_QUOTES` only, without `ENT_SUBSTITUTE` or charset — a second shape in the same file as the new escapes | Promoted to step 3 | Two lines in a file the plan already edits; `ENT_SUBSTITUTE` is the robust form for text that may carry invalid UTF-8. |
| `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php` `resolveAppName()` | Pure fallback chain trapped in an exiting class | Promoted to step 6 | Makes the early-boot fallback testable. |
| `src/classes/Application/ConfigSettings/AppConfig.php` `getSystemEmailRecipients()` | `TypeError` when the setting is undefined | Promoted to step 5 | Found during research; one-line fix on a method the plan already tests. |
| `TestMailSender::escape()` / `DeployCallbackMailBuilder::escape()` | Two identical private escaping helpers; with the template's call sites, six escaping sites in two shapes | Promoted to steps 2, 3 and 7 | The previous revision's "third copy" trigger is met once template call sites count, and they do: a weaker template call is the divergent copy insight bddd007a describes. One static helper on `SystemMail`, which all three callers already depend on, gives a single definition. Existing escaping tests (`TestMailSenderTest::test_noteIsEscaped`, `DeployCallbackMailBuilderTest::test_errorMailEscapesExceptionMessage`) guard the switch. |
| `TestMailSender::send()` catch clause | Catches only `SystemMailException` | Rejected | Every transport and rendering failure already arrives as `SystemMailException`; anything else is a programming error the framework error page should report, and the synthesis recommends not swallowing exceptions. |
| `DeployCallbackBootstrap::_boot()` `error_log()` line | Untested because `_boot()` exits | Rejected | Extracting the catch block would restructure the bootstrap's control flow for one log line; low value against the risk in the deployment path. |
| `MailFunctionTransport::send()` success path | No automated test | Rejected | Needs a working `mail()`; `sendmail_path` is `PHP_INI_SYSTEM` and cannot be set in a test. Covered by the manual verification in Human Actions. |

## Detailed Steps
1. **Remove the deprecated stub.** Delete `src/classes/Application/Mail/Mailer.php` and the then-empty folder `src/classes/Application/Mail/`. Run `composer dump-autoload`. Confirm with a search over `src/`, `tests/` and `hcp-editor/assets`, `hcp-editor/tests` that nothing references `Application\Mail\Mailer` or the `Application\Mail` namespace (plan files and `changelog.md` excepted).
2. **Tighten `SystemMail`** (`src/classes/Application/SystemMails/SystemMail.php`):
   - Remove `getSystemMailer()`.
   - Add (new) `public static function escapeText(string $text) : string` returning `htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. Docblock: the module's single way to embed plain text in HTML mail content (paragraphs, button labels, attributes, layout fields); locale- and driver-independent; safe to call before boot completes.
   - Add (new) a private `normalizeSubject(string $subject) : string`: apply `preg_replace('/[\p{Cc}\x{2028}\x{2029}]+/u', ' ', $subject)`; when that returns `null` (invalid UTF-8), apply `preg_replace('/[\x00-\x1F\x7F]+/', ' ', $subject)` instead; `trim()` the result. In `setSubject()`, store `$this->normalizeSubject(toString($title))`. Update the docblock: the subject is single-line; control characters (C0, DEL, C1) and Unicode line/paragraph separators are collapsed to spaces; on invalid UTF-8 only ASCII control characters are collapsed and other bytes are kept. A subject consisting only of such characters becomes empty and therefore throws `ERROR_NO_SUBJECT_SET` in `createMailer()`, as today.
   - Update the `setPreheaderText()` docblock: plain text, escaped when rendered.
3. **Escape plain-text fields in the template** (`src/themes/default/templates/system-mail/html-email.php`; depends on step 2): echo `SystemMail::escapeText($this->mail->getSubject())` in `<title>` and escape the preheader in the hidden span the same way. Switch the button URL (L185) and the preformatted text (L200) from `htmlspecialchars(…, ENT_QUOTES)` to `SystemMail::escapeText(…)`, so the file has no direct `htmlspecialchars` call left; add the `use` statement if the template lacks one. Change `renderSeparator(MailSeparator $content)` to `renderSeparator()` and its call in `renderContent()`; the `instanceof MailSeparator` check stays.
4. **Keep paragraph line breaks** (`src/classes/Application/SystemMails/MailContents/MailParagraph.php`): in `renderPlainText()`, before `strip_tags()`, replace `<br>` variants (`/<br\s*\/?>/i`) with `"\n"` and closing `</p>` tags (`/<\/p>/i`) with `"\n\n"`; after decoding, collapse three or more consecutive newlines to two and `trim()`.
5. **Harden the recipient getter** (`src/classes/Application/ConfigSettings/AppConfig.php`): read `boot_constant(BaseConfigRegistry::SYSTEM_EMAIL_RECIPIENTS)` into a variable; return `array()` when it is not a string, otherwise `ConvertHelper::explodeTrim(',', $value)`. Extend the docblock: an undefined setting yields an empty list.
6. **Make the app name testable**:
   - In `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php`, add (new) `public static function resolveAppName(?string $driverAppName) : string`: returns `$driverAppName` when non-null and non-empty; otherwise reads `$constant = static::getSystemNameConstant()` and returns `(string)constant($constant)` when `defined($constant)`; otherwise `'Application'`. Docblock: locale- and driver-independent; the bootstrap passes the driver's short name or `null`.
   - Add (new) `protected static function getSystemNameConstant() : string` returning `BaseConfigRegistry::SYSTEM_NAME`, with a docblock naming it the override point for the constant lookup (used by the test stub).
   - In `DeployCallbackBootstrap::sendMail()`, pass `DeployCallbackMailBuilder::resolveAppName(isset($this->driver) ? $this->driver->getAppNameShort() : null)` and delete the private `resolveAppName()` and the then-unused `BaseConfigRegistry` import.
   - Add (new) test stub `tests/AppFrameworkTestClasses/Stubs/SystemMails/UndefinedSystemNameMailBuilder.php` (namespace `AppFrameworkTestClasses\Stubs\SystemMails`), extending `DeployCallbackMailBuilder` and overriding `getSystemNameConstant()` to return `'APP_FRAMEWORK_TESTS_UNDEFINED_SYSTEM_NAME'`. Run `composer dump-autoload`.
7. **Consolidate the callers' escaping** (depends on steps 2 and 6): in `src/classes/Application/SystemMails/Diagnostics/TestMailSender.php` (L40, L42, L45) and `DeployCallbackMailBuilder.php` (L53, L64, L85–L88), replace `$this->escape(…)` with `SystemMail::escapeText(…)` and delete both private `escape()` methods. Confirm with a search that no `function escape(` remains in `src/classes/Application/SystemMails/` or `src/classes/Application/Bootstrap/Screen/`.
8. **Add and update tests** as listed in the Test Plan.
9. **Run verification**: `composer test-filter -- SystemMail`, `composer test-file -- tests/AppFrameworkTests/Admin/IndexerTests.php`, then `composer analyze` (0 errors expected).
10. **Update documentation** as listed in Documentation Updates, including the recount of the `AGENTS.md` §5 stats.

## Dependencies
- Step 1 before step 10 (changelog wording depends on the removal).
- Step 3 and step 7 follow step 2 (both use `SystemMail::escapeText()`); step 7 also follows step 6 (both edit `DeployCallbackMailBuilder.php`).
- Steps 4, 5 and 6 are independent of each other and of step 2.
- Step 8 follows steps 2–7; step 9 follows step 8.

## Required Components
- Deleted: `src/classes/Application/Mail/Mailer.php`, folder `src/classes/Application/Mail/`
- Modified: `src/classes/Application/SystemMails/SystemMail.php`
- Modified: `src/themes/default/templates/system-mail/html-email.php`
- Modified: `src/classes/Application/SystemMails/MailContents/MailParagraph.php`
- Modified: `src/classes/Application/SystemMails/Diagnostics/TestMailSender.php`
- Modified: `src/classes/Application/ConfigSettings/AppConfig.php`
- Modified: `src/classes/Application/Bootstrap/Screen/DeployCallbackMailBuilder.php`
- Modified: `src/classes/Application/Bootstrap/Screen/DeployCallbackBootstrap.php`
- New test stub: `tests/AppFrameworkTestClasses/Stubs/SystemMails/UndefinedSystemNameMailBuilder.php`
- Modified tests: `tests/AppFrameworkTests/SystemMail/MailBuildTest.php`, `RenderingTest.php`, `PlainTextRenderingTest.php`, `DeployCallbackMailBuilderTest.php`, `SendTest.php`
- Modified docs: `changelog.md`, `src/classes/Application/SystemMails/README.md`, `src/classes/Application/SystemMails/module-context.yaml`, `AGENTS.md`

## Assumptions
- The HCP Editor does not use `Application\Mail\Mailer` — confirmed by search; the Editor pins framework 7.8.1 and needs no change in this plan.
- No third-party consumer outside this workspace depends on the stub (user's decision).
- The uncommitted working tree of the original plan is the base; this rework continues on it before anything is committed.
- `tests/application/config/test-ui-config.php` defines `TESTS_SYSTEM_EMAIL_RECIPIENTS` (it does in this checkout, from the `.dist` template).
- The test process defines the `BaseConfigRegistry::SYSTEM_NAME` constant (the test application boots with it), so `test_resolveAppNameFallsBackToSystemName` has a value to compare against.

## Constraints
- No `t()` on the send path, including the new subject normalization, `escapeText()` and plain-text rendering.
- `array()` syntax only.
- `.context/` files are not committed on a feature branch; regenerate locally only if wanted.
- Version stays 7.9.0 (Breaking-XS); the WIP marker stays for the user.

## Out of Scope
- HCP Editor changes — no reference to the stub exists there.
- Configurable transport selection with `getID()` on the transport interface — still no consumer; remains deferred (see Deferred Items).
- Committing regenerated `.context/` files — forbidden on a feature branch by `AGENTS.md` §4; done on `main` in the pre-release flow.
- Hardening `Application_Bootstrap_Screen::$driver` for all bootstraps — out of scope in the original plan and outside this plan's blast radius.
- HTML preview of the test mail on the System mail test screen — a feature, not a follow-up.
- Moving `test_mailJoinsBlocks` from `MailBuildTest` to `PlainTextRenderingTest` — cosmetic; the test is in a valid place and moving it churns history.
- Re-checking the `sitemap.php` diff — research confirmed it contains exactly the new screen's entries.
- Adopting `SystemMail::escapeText()` outside the system mail module and the deployment builder — other framework areas have their own escaping conventions and lie outside this plan's blast radius.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Verify the System mail test screen in the framework test application in a browser, with and without a configured recipient (carried over from the original synthesis; also covers the transport success path). | After the run | Needs a browser session and a local mail setup on the user's machine. |
| 2 | Resolve the v7.9.0 version collision with the Connectors line in the `hcp-platform` checkout, finalize the WIP changelog marker, tag and publish the release. | After the run | Releases and version decisions belong to the user. |
| 3 | Raise the HCP Editor's `mistralys/application_framework` constraint once the release is published. | After the run | Depends on the published release. |

## Acceptance Criteria
- AC-01: `src/classes/Application/Mail/Mailer.php` and the `src/classes/Application/Mail/` folder no longer exist, the classmap is refreshed, and no file in `application-framework` (outside plan folders and `changelog.md`) or in `hcp-editor` (outside `vendor/`) references `Application\Mail\Mailer`.
- AC-02: The v7.9.0 changelog lists the stub's removal (not its deprecation) and names it under Breaking Changes.
- AC-03: `SystemMail::getSystemMailer()` no longer exists.
- AC-04: `SystemMail::setSubject()` collapses each run of control characters (C0 including CR and LF, DEL, C1) and of U+2028/U+2029 into one space and trims; on invalid UTF-8 it still collapses ASCII control characters without error; a subject of such characters only leads to `ERROR_NO_SUBJECT_SET`.
- AC-05: The HTML template escapes the subject in `<title>` and the preheader text through `SystemMail::escapeText()`, and contains no direct `htmlspecialchars` call.
- AC-06: `renderSeparator()` has no parameters and the separator still renders `<hr/>`.
- AC-07: A paragraph's plain text keeps `<br>` as a line break and `</p>` as a blank line, without runs of more than one blank line and without leading or trailing whitespace.
- AC-08: `AppConfig::getSystemEmailRecipients()` returns the trimmed configured addresses, and an empty array when the setting is not a string.
- AC-09: `DeployCallbackMailBuilder::resolveAppName(?string)` takes a single parameter and returns the driver name, else the system name constant, else `'Application'`; the constant name comes from the overridable `getSystemNameConstant()`; `DeployCallbackBootstrap` uses it and has no private `resolveAppName()`.
- AC-10: `composer test-filter -- SystemMail` and `IndexerTests` pass, and `composer analyze` reports 0 errors.
- AC-11: `src/classes/Application/SystemMails/README.md` documents the subject normalization, the escaped preheader and `SystemMail::escapeText()`; `module-context.yaml` lists `escapeText()`; and `AGENTS.md` §5 stats match a fresh count.
- AC-12: `SystemMail::escapeText()` escapes with `ENT_QUOTES | ENT_SUBSTITUTE` in UTF-8; `TestMailSender` and `DeployCallbackMailBuilder` use it and no longer declare a private `escape()`, and their existing escaping tests still pass.

## Testing Strategy
Unit tests in the existing `tests/AppFrameworkTests/SystemMail/` files, following their current base classes (`ApplicationTestCase` for anything that renders or reads config, plain `TestCase` for content blocks). Removals (stub, accessor, private helpers) are verified by search and PHPStan, since a test asserting a class's absence protects nothing. The escaping consolidation is guarded by the callers' existing escaping tests plus a direct test of the helper. The full SystemMail group, `IndexerTests` and `composer analyze` form the exit gate.

## Test Plan
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php::test_subjectControlCharactersAreCollapsed` — `"Line one\r\nLine two\t end"` becomes `'Line one Line two end'` — AC-04
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php::test_subjectUnicodeSeparatorsAreCollapsed` — `"One\u{2028}Two\u{2029}Three\u{0085}Four"` becomes `'One Two Three Four'` — AC-04
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php::test_subjectWithInvalidUTF8StillCollapsesControlCharacters` — `"Bad \xC3\x28 byte\r\nnext"` becomes `"Bad \xC3\x28 byte next"` without an error — AC-04
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php::test_subjectOfControlCharactersOnlyIsEmpty` — `setSubject("\r\n\u{2028}")` gives `''` and `createMailer()` throws `ERROR_NO_SUBJECT_SET` — AC-04
- `tests/AppFrameworkTests/SystemMail/MailBuildTest.php::test_escapeText` — `SystemMail::escapeText('A <b> & "c" \'d\'')` equals `'A &lt;b&gt; &amp; &quot;c&quot; &#039;d&#039;'`, and an invalid UTF-8 byte is replaced with U+FFFD instead of yielding `''` — AC-12
- `tests/AppFrameworkTests/SystemMail/RenderingTest.php::test_subjectIsEscaped` — subject `'A <b> & "c"'` appears escaped in `<title>` and the raw `<b>` does not — AC-05
- `tests/AppFrameworkTests/SystemMail/RenderingTest.php::test_preheaderIsEscaped` — preheader `'<i>preview</i>'` appears as `&lt;i&gt;preview&lt;/i&gt;` — AC-05
- `tests/AppFrameworkTests/SystemMail/RenderingTest.php::test_separatorRendersRule` — a mail with `separator()` renders `<hr/>` — AC-06
- Search check (step 3) — no `htmlspecialchars` call remains in `html-email.php` — AC-05
- `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php::test_paragraphKeepsLineBreaks` — `'One<br>Two<br/>Three'` gives `"One\nTwo\nThree"` — AC-07
- `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php::test_paragraphKeepsParagraphBreaks` — `'<p>One</p><p>Two</p>'` gives `"One\n\nTwo"` — AC-07
- `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php::test_paragraphStripsTags` (existing) — still passes unchanged — AC-07
- `tests/AppFrameworkTests/SystemMail/SendTest.php::test_systemEmailRecipientsAreParsedFromConfig` — `AppConfig::getSystemEmailRecipients()` equals the trimmed, non-empty tokens of `TESTS_SYSTEM_EMAIL_RECIPIENTS` — AC-08
- Code review of `AppConfig::getSystemEmailRecipients()` — the non-string branch returns `array()` (the boot constant cannot be undefined inside the test process) — AC-08
- `tests/AppFrameworkTests/SystemMail/DeployCallbackMailBuilderTest.php::test_resolveAppNameUsesDriverName` — `DeployCallbackMailBuilder::resolveAppName('Editor')` returns `'Editor'` — AC-09
- `tests/AppFrameworkTests/SystemMail/DeployCallbackMailBuilderTest.php::test_resolveAppNameFallsBackToSystemName` — `DeployCallbackMailBuilder::resolveAppName(null)` and `resolveAppName('')` return the value of the `BaseConfigRegistry::SYSTEM_NAME` constant — AC-09
- `tests/AppFrameworkTests/SystemMail/DeployCallbackMailBuilderTest.php::test_resolveAppNameDefault` — `UndefinedSystemNameMailBuilder::resolveAppName(null)` returns `'Application'` — AC-09
- `tests/AppFrameworkTests/SystemMail/TestMailSenderTest.php::test_noteIsEscaped` (existing) and `DeployCallbackMailBuilderTest.php::test_errorMailEscapesExceptionMessage` (existing) — still pass after the switch to `SystemMail::escapeText()` — AC-12
- Search check (step 7) — no `function escape(` in `src/classes/Application/SystemMails/` or `src/classes/Application/Bootstrap/Screen/` — AC-12
- Search check (step 1) and `composer analyze` — no reference to the stub or to `getSystemMailer()` remains — AC-01, AC-03
- Exit gate (step 9): `composer test-filter -- SystemMail`, `IndexerTests`, `composer analyze` — AC-10
- Review check of `changelog.md`, `README.md`, `module-context.yaml`, `AGENTS.md` — AC-02, AC-11

## Documentation Updates
- `changelog.md` (v7.9.0 section) — replace `Mail: Deprecated the unused \`Application\Mail\Mailer\` class.` with `Mail: Removed the unused \`Application\Mail\Mailer\` class.`; add `SystemMails: Control characters and Unicode line separators in subjects are collapsed to spaces.`, `SystemMails: Added \`SystemMail::escapeText()\` for embedding plain text in mail content.`, `SystemMails: Subject and preheader are escaped in the HTML layout.`, `SystemMails: Plain-text paragraphs keep their line breaks.`, `Config: \`getSystemEmailRecipients()\` returns an empty list when the setting is undefined.`; under Breaking Changes add `Removed the unused \`Application\Mail\Mailer\` class.`
- `src/classes/Application/SystemMails/README.md` — note that the subject is single-line (control characters and Unicode line separators collapsed), that subject and preheader are plain text, escaped in the HTML layout, and that `SystemMail::escapeText()` is the way to embed external text in `para()` and button content.
- `src/classes/Application/SystemMails/module-context.yaml` — extend the `SystemMail (…)` keyword with `escapeText()`.
- `AGENTS.md` §5 — recount unit and integration test files and class files and correct the figures (synthesis follow-up).
- `.context/` — not updated in this plan (feature branch rule).

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | Configurable transport selection with `getID()` on `SystemMailTransportInterface` | Synthesis, Deferred (WP-001) | Still no second transport or configuration consumer. | Reconsider when an application needs SMTP or another transport. |
| 2 | Automated test of the `MailFunctionTransport` success path | Synthesis, Follow-up (WP-001/QA) | `sendmail_path` cannot be set inside a test process. | Reconsider if the test environment gains a sink MTA; covered manually by Human Action 1. |
| 3 | Test of the `error_log()` line in `DeployCallbackBootstrap::_boot()` | Synthesis, Coverage gaps (QA) | Requires restructuring the exiting bootstrap. | Reconsider if `_boot()` is refactored for other reasons. |

## Risks & Mitigations
| Risk | Mitigation |
|------|------------|
| **A consumer outside the workspace uses `Application\Mail\Mailer`** | The class is empty, so any use is trivially replaceable; the removal is listed under Breaking Changes. |
| **Subject normalization alters an existing subject** | Only control characters and the two Unicode separators are affected; printable text, including other Unicode, is unchanged. Tests pin the behaviour, including the invalid-UTF-8 fallback. |
| **Escaping changes a subject or preheader that carried entities on purpose** | No caller passes markup or entities today (verified); documented as plain text in the README. |
| **Switching the template's URL and preformatted escapes to `ENT_SUBSTITUTE` changes output** | For valid UTF-8 the output is identical; only invalid byte sequences now become U+FFFD instead of an empty string, which is the intended robustness gain. `test_separatorRendersRule` and the existing rendering tests run over the template. |
| **Paragraph line-break regex mangles attributes or nested markup** | Only `<br…>` and `</p>` are matched; everything else still goes through `strip_tags()` as before. |
| **The protected `getSystemNameConstant()` is used as an extension point beyond tests** | Its docblock names it the constant lookup override; overriding it only changes which constant name is read, so misuse cannot bypass the driver name or the final fallback. |

## Recommended Workflow
- **Workflow:** standalone
- **Rationale:** Small, well-understood follow-ups inside one module family of a single repository, with a clear test plan that one developer session can complete and verify.
