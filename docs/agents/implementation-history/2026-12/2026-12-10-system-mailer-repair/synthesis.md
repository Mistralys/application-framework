# Synthesis: System Mailer Repair

### Outcome Summary

The framework's system mailer was rebuilt so that mails are assembled on a single PHPMailer instance and every send failure raises a logged SystemMailException (codes 159601 to 159607), with the transport moved behind a testable interface. The deployment callback now builds its status mail through a driver- and locale-independent builder, and a new Developer tools "System mail test" screen sends a test mail to one configured recipient and shows the full result. All 8 work packages passed every pipeline stage with no blocking findings; the release is prepared as WIP v7.9.0 (Breaking-XS) but not tagged, and the new screen has not been verified manually in a browser.

### Metrics

- Work packages: 8 of 8 COMPLETE, all pipeline stages PASS (0 missing stages).
- Full suite (WP-004 QA): 1645 tests, 4824 assertions, 0 failures.
- SystemMail test group: 48 tests, 116 assertions pass (WP-008 QA); exit gate (WP-007): 43 tests pass across IndexerTests and all 8 SystemMail test files.
- `composer analyze`: 0 errors across 2276 files (exit gate evaluated absolutely, no baseline worktree needed).
- Security audits (WP-002, 004, 005, 006, 007): 0 security issues, only Low hardening observations.
- Code reviews: 0 Blocking, 0 Fix-Forward across all WPs.
- Failed metrics / blockers: none. One PHPUnit/vendor deprecation (PHP 8.6, Composer phar / application-utils-core) appears in test runs; not project code.

### Strategic Recommendations

- Single build point for PHPMailer (`createMailer()`) removes the two-instance bug class that hid the original defect; keep it that way.
- Throwing `SystemMailException` instead of returning status prevents silent failures; callers must not swallow it.
- Shared mailer immutability: protected `createTransport()` memoized by a public getter with no setter keeps the process-wide `SystemMailer` safe and tests free of tearDown resets (reviewer gold nugget).
- Keep the send path free of `t()`: localization initializes after database/session/auth, so `t()` throws in exactly the early-boot case the error mail serves.
- Extract exit-calling logic (`_boot()`, redirecting screens) into plain classes (`DeployCallbackMailBuilder`, `TestMailSender`) so it is unit-testable in CLI.
- No `mail()` fallback and no automatic HTML-to-plain-text degradation: both mask template/MTA bugs.

### Code Insights

**Developer**
- `SystemMail.php`: added unspecified public `getSystemMailer()` accessor; remove if unused (flagged also by QA, Security, Reviewer).
- `html-email.php`: subject in `<title>` echoed unescaped; `renderSeparator()` has an unused `$content` parameter.
- `NoLocaleScope`: typed static `$translator` cannot be unset via reflection; restored as null (equivalent).
- `sitemap.php` regeneration produced a larger diff than one entry; check whether the tracked file was stale.
- `test_mailJoinsBlocks` lives in `MailBuildTest` rather than `PlainTextRenderingTest` (cosmetic deviation).

**QA**
- Coverage gaps: `AppConfig::getSystemEmailRecipients()` untested; transport success path untested; `DeployCallbackBootstrap` wiring (`resolveAppName`, error_log line) untested because `_boot()` exits; screen rendering not automatable in CLI.
- Edge cases: paragraph plain text loses `<br>`/`<p>` line breaks; `TestMailSender` catches only `SystemMailException`.

**Security Auditor**
- Low hardening: CR/LF in a caller-supplied subject would be written raw into log lines; consider collapsing control characters in `send()`. Subject/preheader unescaped in the template.

**Reviewer**
- Wording alignment of `para()`/`button()` docblocks (done by Documentation).

**Release Engineer**
- Version decision: minor bump 7.8.1 to 7.9.0, Breaking-XS; WIP marker left for the user.

### Deferred & Follow-Up Items

- **Deferred** (WP-003, Planner): removal of the deprecated `Application\Mail\Mailer` stub in the next major version.
- **Deferred** (WP-001, plan rationale): configurable transport selection with `getID()` on the interface; no consumer yet.
- **Follow-up** (WP-001/QA, low): add tests for `AppConfig::getSystemEmailRecipients()` and the transport success path.
- **Follow-up** (WP-005/QA, low): extract `resolveAppName()` into a testable helper.
- **Follow-up** (WP-004/Security/Reviewer, low): remove unused `getSystemMailer()` or confirm use; collapse control characters in the subject before logging.
- **Follow-up** (WP-002, low): escape the subject in `<title>`; remove unused `$content` parameter of `renderSeparator()`; preserve line breaks in paragraph plain text.
- **Follow-up** (WP-007, medium): manual verification of the System mail test screen in the test application, with and without a configured recipient.
- **Follow-up** (WP-007, low): verify the `sitemap.php` diff size is expected.
- **Follow-up** (WP-004/WP-007 Documentation, low): regenerate stale `.context/` files with `ctx generate`; do NOT commit `.context/` changes from the feature branch.
- **Follow-up** (WP-008, release): user must finalize the WIP v7.9.0 changelog marker, tag and publish, and check for a version collision with the Connectors line also targeting 7.9.0 in another checkout. Human action.
- **Follow-up** (WP-008, low): AGENTS.md section 5 stats refreshed approximately; verify.
- **Out-of-scope** (WP-005): hardening `Application_Bootstrap_Screen::$driver` for all bootstraps.
- **Out-of-scope** (WP-007): HTML preview of the test mail on the screen.

### Next Steps

- Manually verify the System mail test screen in the framework test application and, ideally, run the deploy callback once with a local mail setup.
- Commit while excluding generated `.context/` files; finalize and tag 7.9.0 after resolving the Connectors version collision.
- Seed the next plan with the low-priority hardening and coverage items above, and decide on configurable transport selection.
