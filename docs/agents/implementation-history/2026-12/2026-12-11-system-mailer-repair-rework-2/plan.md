# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: none — Plan Architect Reviewer v2.7.0

## Prior Project Context
Strategic vision (mid-term): improve test coverage, stricter typing. This plan is the hardening follow-up named in the Next Steps of `docs/agents/implementation-history/2026-12/2026-12-10-system-mailer-repair-rework-1/synthesis.md`. Rework 1 introduced `SystemMail::escapeText()` as the single escaping helper (insight `e8b39cf0-3b36-4203-9aa7-776d39ae3ad3`, which names the three gaps closed here) and established the rule that the send path stays locale-free and every failure throws a `SystemMailException` (insight `fe7fb69a-5206-4907-9d9d-a1045eac9d93`).

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| e8b39cf0-3b36-4203-9aa7-776d39ae3ad3 | System mail: route all content escaping through SystemMail::escapeText() and normalize subjects in setSubject() | The "Known gaps" sentence: the button label is now escaped, `MailButton` now has a URL scheme allow-list (https, http, mailto), and invalid-UTF-8 subject/preheader rendering is now tested. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |
| fe7fb69a-5206-4907-9d9d-a1045eac9d93 | Keep the SystemMailer send path free of t(): it runs in early-boot error cases | The claim "failures throw SystemMailException (codes 159601-159607)": the range is now 159601-159608. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary
Closes the low-priority hardening items 1 to 4 of the rework-1 synthesis for the System Mails module of the Application Framework: the button label is escaped in the HTML mail and treated as plain text everywhere, `MailButton` accepts only `https`, `http` and `mailto` URLs and throws a new `SystemMailException` code otherwise, and the missing edge-case tests (invalid-UTF-8 subject and preheader rendering, three or more consecutive breaks, uppercase tags) are added. This plan carries the actionable items of the rework-1 `synthesis.md`. All changes join the unreleased v7.9.0.

## Architectural Context
- `src/classes/Application/SystemMails/` holds `SystemMail` (builds one PHPMailer from content blocks), `SystemMailer`, `SystemMailException` (codes 159601 to 159607), the content blocks in `MailContents/` (`BaseMailContent`, `MailButton`, `MailParagraph`, `MailPreformatted`, `MailSeparator`) and `Diagnostics/TestMailSender`.
- The HTML layout is `src/themes/default/templates/system-mail/html-email.php`; it already routes subject, preheader, preformatted content and the button URL through `SystemMail::escapeText()`; only the button label is echoed raw (L185).
- `SystemMail::button()` constructs `MailButton` directly; `TestMailSender` (the only framework caller) catches `SystemMailException` and returns a failed `TestMailResult`.
- Rules in `docs/agents/project-manifest/constraints.md` (System Mails): no `t()` on the build/send path, locale-independent English messages, every failure throws and is logged.
- Tests live in `tests/AppFrameworkTests/SystemMail/`; stubs in `tests/AppFrameworkTestClasses/Stubs/SystemMails/`.

## Approach / Architecture
1. **URL validation lives in `MailButton`**, at construction, so an invalid button can never exist and never reaches either renderer. A public constant `MailButton::ALLOWED_URL_SCHEMES` (`['https', 'http', 'mailto']`) is the single list, and a public static `MailButton::isAllowedURL(string $url) : bool` is the single check. The check is fail-closed: the URL must start (case-insensitive, no leading whitespace) with `https://`, `http://` or `mailto:`, must have at least one character after the prefix, and must contain no whitespace or control characters anywhere. Relative URLs, scheme-relative URLs (`//host`), empty strings, other schemes (`javascript:`, `data:`, `vbscript:`, `file:`, `ftp:`), obfuscated forms (leading space, embedded tab or newline) and byte sequences that are not valid UTF-8 are all rejected. The regex is built from the constant so the list is not duplicated.
2. **New error code** `SystemMailException::ERROR_INVALID_BUTTON_URL = 159608`. The message is fixed English text without the URL; the offending URL goes into the exception details, following the existing throw sites in `SystemMail.php`. The send path stays free of `t()`.
3. **Label contract: plain text.** The label is escaped with `SystemMail::escapeText()` in `html-email.php`, and `MailButton::renderPlainText()` returns the label verbatim (no `strip_tags`, no entity decoding), so the HTML and plain-text alternatives show the same text. The only caller already passes plain text. The README line "Label is HTML" and the `SystemMail::button()` docblock are corrected.
4. **Tests** cover each item, with the allow-list matrix in a new dedicated test class.

## Rationale
The URL check belongs to the block because escaping an `href` does not stop `javascript:` or `data:` targets, and because the block is the one place both renderers and every caller pass through; checking in the template would only protect the HTML body and fail late, inside rendering (code 159607). Throwing on a bad URL matches the module rule that failures are reported, not hidden; silently dropping the button would hide a caller bug. Making the label plain text is the smaller contract change: the only caller passes plain text, whereas keeping it HTML would leave an unescaped injection point that the allow-list does not cover. The constant is justified by a current consumer (the check) and by the growth trajectory of adding a scheme such as `tel` without touching the regex. Allowing relative URLs was rejected because mail clients cannot resolve them.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Where to validate the URL | `MailButton` constructor | Template only; `SystemMail::button()` only | Constructor covers direct `new MailButton()`, both renderers and fails early with a clear code; the template would fail late and only for HTML. |
| Behaviour on a bad URL | Throw `SystemMailException` (159608) | Drop the button silently; render the label without link | Matches the module's no-silent-failure rule; dropping hides caller bugs. |
| Scheme list shape | Class constant + static `isAllowedURL()` | Inline regex; configurable allow-list on `SystemMailer` | Constant keeps one list with a clear extension point; a per-mailer setting has no consumer. |
| Label contract | Plain text, escaped in HTML, verbatim in plain text | Keep HTML label and sanitize; escape in HTML only | One rule for both renderers; sanitizing HTML adds a parser for no caller. |
| Relative URLs | Rejected | Allowed | Mail clients cannot resolve them. |

## Pattern Alignment
- Dedicated `ERROR_*` constant per failure in `SystemMailException.php`; the new code continues the module range 159601 to 159607.
- Escaping through `SystemMail::escapeText()` (`src/classes/Application/SystemMails/SystemMail.php`), as the title, preheader and preformatted block already do.
- Test layout follows `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php` (block-level `TestCase`) and `RenderingTest.php` (`ApplicationTestCase` with `$this->mailer`). No departures.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Application/SystemMails/MailContents/MailButton.php` | URL accepted unchecked; label contract inconsistent between HTML and plain text | Promoted to steps 2 and 3 | Core of the plan. |
| `src/themes/default/templates/system-mail/html-email.php` | Button label echoed raw | Promoted to step 3 | Core of the plan. |
| `src/classes/Application/SystemMails/Admin/Screens/SystemMailTestDevMode.php` | Two raw `htmlspecialchars(..., ENT_QUOTES)` calls without `ENT_SUBSTITUTE` (blank output on invalid UTF-8); last divergent escape copies in the module | Rejected | The screen is not touched by this plan, so it is outside the blast radius; it is a two-line change for a follow-up and can be pulled in from the Scope Overview. |
| `tests/AppFrameworkTests/SystemMail/MailBuildTest.php` | `assertExceptionCode()` is private; new tests need the same assertion | Rejected | The new tests use PHPUnit's `expectException`/`expectExceptionCode` and need no shared helper; extracting one would touch an unrelated, passing test class. |

## Detailed Steps
1. **Exception code.** In `src/classes/Application/SystemMails/SystemMailException.php` add `public const int ERROR_INVALID_BUTTON_URL = 159608;` with a docblock ("A mail button URL is not an allowed https, http or mailto URL."). Confirm again with a search that 159608 is unused.
2. **URL allow-list in `MailButton`.** In `src/classes/Application/SystemMails/MailContents/MailButton.php` add `public const array ALLOWED_URL_SCHEMES = ['https', 'http', 'mailto'];` and `public static function isAllowedURL(string $url) : bool` implementing the rule in Approach item 1 (fail closed, including on non-UTF-8 input). The constructor calls it and throws `SystemMailException` with `ERROR_INVALID_BUTTON_URL`, a fixed English message and the URL in the details. Update the constructor `@throws` and `SystemMail::button()` docblocks.
3. **Label as plain text.** In `html-email.php` (L185) change `echo $content->getLabel()` to `echo SystemMail::escapeText($content->getLabel())`. In `MailButton::renderPlainText()` return `$this->label.': '.$this->url` (no `strip_tags`, no `html_entity_decode`). Correct the `SystemMail::button()` docblock to say the label is plain text. Check that the label `text-transform: capitalize` styling needs no change.
4. **Verify existing callers and fixtures.** Search `tests/` and `src/` for `button(` and `MailButton` and confirm every URL passed is `https`, `http` or `mailto`, including the URL `TestMailSender` receives in `tests/AppFrameworkTests/SystemMail/TestMailSenderTest.php`; fix any fixture that passes a relative URL. Depends on steps 2 and 3.
5. **Update existing tests.** In `PlainTextRenderingTest.php` change `test_buttonLabelAndURL` to the verbatim label contract. Depends on step 3.
6. **New tests.** Add the tests listed in the Test Plan: new `tests/AppFrameworkTests/SystemMail/MailButtonTest.php`; additions to `PlainTextRenderingTest.php`, `RenderingTest.php` and `TestMailSenderTest.php`. Depends on steps 2 to 4.
7. **Hand-maintained documentation.** Apply every hand-edited change under Documentation Updates (module README, both `module-context.yaml` occurrences, `constraints.md`, `folder-structure.md`, `changelog.md`). Do not edit `modules-overview.md`, `module-glossary.md` or `.context/` by hand: they are generated. Finish with a repository search for `159607` and `159601-159607` outside `docs/agents/implementation-history/` and `docs/agents/plans/`; every remaining range statement must read 159608, and only single-code references to 159607 (the HTML rendering failure) may remain. Depends on steps 1 to 3.
8. **Regenerate generated documentation.** Run `composer build-docs` (per `AGENTS.md`: module docs plus CTX). It regenerates `docs/agents/project-manifest/modules-overview.md` from the `module-context.yaml` description, `docs/agents/project-manifest/module-glossary.md` from its keywords, and the `.context/` files from the README and sources, so it must run after step 7. Check that the system-mails row in `modules-overview.md`, the SystemMailException row in `module-glossary.md` and `.context/framework-core-system-overview.md` now state 159601 to 159608. Depends on step 7.
9. **Exit gate.** Run `composer test-filter -- SystemMail` and `composer analyze`; both must be clean (the known Composer `spl_object_hash` deprecation is unrelated). The gate is judged by absolute results, so no baseline capture is needed. Depends on steps 1 to 8.

## Dependencies
- Step order: 1 → 2 → 3 → 4 → (5, 6) → 7 → 8 → 9. Step 7 can start after step 3; step 8 runs only after step 7.
- No other repository changes; no symlink switch is needed.

## Required Components
- Modified: `src/classes/Application/SystemMails/SystemMailException.php`, `src/classes/Application/SystemMails/MailContents/MailButton.php`, `src/classes/Application/SystemMails/SystemMail.php` (docblock only), `src/themes/default/templates/system-mail/html-email.php`, `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php`, `tests/AppFrameworkTests/SystemMail/RenderingTest.php`, `tests/AppFrameworkTests/SystemMail/TestMailSenderTest.php`.
- New: `tests/AppFrameworkTests/SystemMail/MailButtonTest.php`; new constant `MailButton::ALLOWED_URL_SCHEMES`, new method `MailButton::isAllowedURL()`, new constant `SystemMailException::ERROR_INVALID_BUTTON_URL`.

## Assumptions
- Allowed schemes are `https`, `http` and `mailto` only (user decision, 2026-12-11); relative URLs are rejected (confirmed together with the schemes).
- No code outside this workspace calls `SystemMail::button()` with an HTML label or a non-allowed URL; none exists in `hcp-editor/src`. Because v7.9.0 is unreleased, the change is noted as breaking rather than versioned separately.

## Constraints
- No `t()` on the build/send path; the new exception message is fixed English text.
- No new error-code allocation outside the module range; 159608 continues it.
- Do not edit anything under `docs/agents/implementation-history/`.

## Out of Scope
- Audit logging for the test mail trigger (synthesis item 5) — separate concern with its own design (what to log, where, the message-log semantics in insight `51cc26d9-18b3-41c1-934f-0b27c18f6b66`); listed under Deferred Items.
- Exit gate baseline diff (item 6) and the untestable non-string recipient branch (item 7) — accepted as out of scope in the synthesis.
- Normalizing control characters or newlines inside the button label — not raised by any review; the label is escaped, which is the requested fix.
- Releasing v7.9.0 — a user task after the run.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Commit the files regenerated in step 8 (`modules-overview.md`, `module-glossary.md`, and the `.context` files including the untracked `.context/modules/system-mails/`) together with this work; per `AGENTS.md`, commit `.context/` on `main` only | After the run | Git writes are a user task in this workspace. |
| 2 | When the v7.9.0 release is cut, confirm that the changelog Breaking Changes entries (Mailer removal, button label and URL rules) are accurate | After the run | Releasing is a user task. |

## Acceptance Criteria
- AC-01: `MailButton` and `SystemMail::button()` accept `https://`, `http://` and `mailto:` URLs (scheme case-insensitive).
- AC-02: Any other scheme (`javascript:`, `data:`, `vbscript:`, `file:`, `ftp:`) throws `SystemMailException` with code 159608; `TestMailSender` reports it as a failed `TestMailResult` instead of throwing.
- AC-03: Relative URLs, scheme-relative URLs, empty strings, URLs with leading whitespace, embedded whitespace or control characters, and URLs that are not valid UTF-8 are rejected with code 159608.
- AC-04: The HTML mail escapes the button label; the plain-text alternative shows the label verbatim, without tag stripping.
- AC-05: Invalid-UTF-8 subject and preheader render in the HTML mail with U+FFFD substitution, never as raw invalid bytes or an empty string.
- AC-06: Existing callers and tests that pass valid URLs keep working unchanged.
- AC-07: Three or more consecutive `<br>`/`</p>` breaks collapse to one blank line in plain text, and uppercase `<BR>`/`<P>` tags are handled like lowercase ones.
- AC-08: `composer test-filter -- SystemMail` and `composer analyze` pass with no new errors.
- AC-09: The documentation reflects the new code range 159601 to 159608, the allow-list and the plain-text label contract; no hand-maintained or generated file outside `docs/agents/implementation-history/` and `docs/agents/plans/` still states the range as ending at 159607.

## Testing Strategy
Unit tests per block in the existing `SystemMail` test directory: an allow-list matrix on `MailButton`, rendering assertions on the HTML and plain-text output, and a regression check through `TestMailSender`. Edge cases are asserted against the verified behaviour of `MailParagraph::renderPlainText()`, which is tested, not changed. Run through `composer test-filter -- SystemMail`, then `composer analyze`.

## Test Plan
- `tests/AppFrameworkTests/SystemMail/MailButtonTest.php::test_allowedSchemes` — https, http, mailto and `HTTPS://` build without exception — AC-01
- `MailButtonTest::test_disallowedSchemesThrow` — `javascript:`, `JaVaScRiPt:`, `data:`, `vbscript:`, `file:`, `ftp:` throw code 159608 — AC-02
- `MailButtonTest::test_buttonMethodThrows` — `SystemMail::button()` with `javascript:` throws 159608 — AC-02
- `MailButtonTest::test_obfuscatedURLsThrow` — leading space, `"java\tscript:alert(1)"`, `"https://a\nb"`, control character — AC-03
- `MailButtonTest::test_relativeAndEmptyURLsThrow` — `/path`, `//evil.example`, `example.com`, `''`, `https://` (no host) — AC-03
- `MailButtonTest::test_invalidUTF8URLThrows` — `"https://example.com/\xC3\x28"` throws — AC-03
- `MailButtonTest::test_isAllowedURL` — static check returns true/false for a short sample — AC-01, AC-03
- `tests/AppFrameworkTests/SystemMail/TestMailSenderTest.php::test_invalidScreenURLReturnsFailure` — a `javascript:` screen URL yields a failed result with code 159608, no throw — AC-02
- `TestMailSenderTest` existing tests re-run unchanged with their URLs — AC-06
- `tests/AppFrameworkTests/SystemMail/RenderingTest.php::test_buttonLabelIsEscaped` — label `A <b>&"x"` appears as `A &lt;b&gt;&amp;&quot;x&quot;` and not raw — AC-04
- `RenderingTest::test_subjectInvalidUTF8IsSubstituted` — `<title>` contains U+FFFD and no raw invalid byte — AC-05
- `RenderingTest::test_preheaderInvalidUTF8IsSubstituted` — preheader span contains U+FFFD, not empty — AC-05
- `tests/AppFrameworkTests/SystemMail/PlainTextRenderingTest.php::test_buttonLabelAndURL` (modified) — label `Click <b>me</b>` stays verbatim in `Label: URL` — AC-04
- `PlainTextRenderingTest::test_paragraphCollapsesThreeOrMoreBreaks` — `A<br><br><br><br>B` and `<p>A</p><p></p><p>B</p>` produce one blank line — AC-07
- `PlainTextRenderingTest::test_paragraphUppercaseTags` — `A<BR>B`, `<P>A</P><P>B</P>`, `A<BR/>B` — AC-07
- Full run of `composer test-filter -- SystemMail` and `composer analyze` — AC-08
- Documentation check (step 7 search, step 8 regeneration) — no range statement "159601 to 159607" or "159601-159607" remains outside `implementation-history/` and `plans/`; the README, the generated overview and glossary rows and the changelog state 159608, the allow-list and the plain-text label — AC-09

## Documentation Updates
- `src/classes/Application/SystemMails/README.md` — content blocks table: Button row becomes "Label is plain text, escaped; URL must be https, http or mailto and is escaped"; error code table gains 159608 `ERROR_INVALID_BUTTON_URL`; mention that `button()` throws.
- `src/classes/Application/SystemMails/module-context.yaml` — both occurrences: the `description` (L8, "codes 159601 to 159608") and the keyword entry (L18, "SystemMailException (error codes 159601 to 159608)"). These are the sources of the generated overview and glossary rows.
- `docs/agents/project-manifest/constraints.md` (System Mails section: the `send()` line at L508 gets the range 159601 to 159608, and a new rule states that button URLs are limited to https, http and mailto; L511 on code 159607 stays) — hand-edited.
- `docs/agents/folder-structure.md` (L122, `SystemMails` entry) — "codes 159601-159608"; hand-edited.
- `changelog.md` — under the existing v7.9.0 entry: change the existing bullet at L12 to "Send failures throw `SystemMailException` (159601 to 159608) and are logged."; add SystemMails bullets for the button URL allow-list (new code 159608), the plain-text button label, and the added edge-case tests; add the button label and URL rules to "Breaking Changes".
- `docs/agents/project-manifest/modules-overview.md` (system-mails row) and `docs/agents/project-manifest/module-glossary.md` (SystemMailException row) — generated, not hand-edited: regenerated by `composer build-docs` in step 8 from the `module-context.yaml` changes.
- `.context/` (`framework-core-system-overview.md`, `modules/system-mails/`) — generated: regenerated by `composer build-docs` in step 8, after all hand-edited sources are updated.
- `WHATSNEW.xml` — no change: developer-facing framework change only.

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | Audit logging for the test mail trigger | Synthesis rework 1, Deferred item 5 | Separate design question (what and where to log); low priority | Reconsider when other developer-screen actions get audit logging (see `AppSettingWriter`). |
| 2 | Log line of `error_log()` in `DeployCallbackBootstrap::_boot()` stays untested | Synthesis rework 1, Deferred item 8 | Not part of the requested hardening; low priority | Reconsider with any change to `DeployCallbackBootstrap`. |
| 3 | Use import instead of an inline FQCN for `AppConfig` in `SendTest` | Synthesis rework 1, Deferred item 9 | Style only; `SendTest.php` is not touched by this plan | Fold into the next change to `SendTest.php`. |

## Risks & Mitigations
| Risk | Mitigation |
|------|------------|
| **An existing caller or fixture passes a relative or non-allowed URL** | Step 4 searches callers and fixtures before the tests are written; `TestMailSender` reports the failure instead of throwing. |
| **Fail-closed regex rejects an unusual but legitimate URL (spaces, non-ASCII)** | The documented rule requires encoded URLs; the README states it, and the exception details carry the offending URL for diagnosis. |
| **External callers relied on an HTML label** | v7.9.0 is unreleased; the change is listed under Breaking Changes. |
| **PHPStan complaints on the new constant or static method** | Step 8 runs `composer analyze` as part of the exit gate. |

## Recommended Workflow
- **Workflow:** standalone
- **Rationale:** A single-module change of four small steps within established patterns, which one developer session can implement and verify.
