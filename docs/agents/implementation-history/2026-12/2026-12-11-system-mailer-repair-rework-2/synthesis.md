
## Synthesis

### Completion Status
- Date: 2026-12-11
- Status: COMPLETE
- Completed by: Standalone Developer Agent
- Research brief: used
- Archived in Ledger: 2026-12-11

### Outcome Summary

The System Mails hardening items of the rework-1 synthesis are closed. `MailButton` now rejects every URL that is not `https`, `http` or `mailto` with the new `SystemMailException` code 159608, the button label is treated as plain text (escaped in the HTML mail, verbatim in plain text), and the missing edge-case tests were added. Documentation, including the generated module docs, states the range 159601 to 159608.

### Implementation Summary
- `MailButton::ALLOWED_URL_SCHEMES` and `MailButton::isAllowedURL()` provide a fail-closed check, built from the constant; the constructor throws `ERROR_INVALID_BUTTON_URL` (159608) with a fixed English message and the scrubbed URL in the details.
- `html-email.php` escapes the button label through `SystemMail::escapeText()`; `MailButton::renderPlainText()` returns the label verbatim.
- `SystemMail::button()` docblock states the plain-text label and URL rule.
- New `MailButtonTest`; additions to the rendering, plain-text and test-mail-sender tests.

### Documentation Updates
- SystemMails README, `module-context.yaml`, `constraints.md`, `folder-structure.md` and `changelog.md` (v7.9.0 entries plus Breaking Changes) updated by hand.
- `modules-overview.md`, `module-glossary.md` and `.context/` regenerated with `composer build-docs`; no stale 159607 range statement remains outside history and plans.
- `WHATSNEW.xml` unchanged: developer-facing change only.

### Verification Summary
- Tests run: `composer test-filter -- SystemMail`
- Static analysis run: `composer analyze`
- Result: PASS (the known deprecation notice and config constant warnings are unrelated).

### Code Insights

#### Implementation Decisions
- [MEDIUM] (decision) `MailContents/MailButton.php`: The offending URL in the exception details goes through `mb_scrub()`, because an invalid-UTF-8 URL otherwise broke the error-log JSON encoding. Other throw sites that put caller strings in details may share the weakness.
- [LOW] (decision) `MailContents/MailButton.php`: One regex is built from `ALLOWED_URL_SCHEMES`; http/https require `://`, other schemes only a colon, so adding a scheme needs no regex edit.

#### Follow-Up Items
- [RESOLVED] (debt) `ErrorLog::logTrace()`: Trace serialization did not substitute invalid UTF-8, so exceptions with invalid-UTF-8 call arguments made error logging throw and mask the original exception. Fixed in a follow-up: `logTrace()` now scrubs all strings of the serialized trace; the `zend.exception_ignore_args` workaround was removed from `MailButtonTest`, which now covers the case as a regression test.

### Additional Comments
- Commit the regenerated files, including the untracked `.context/modules/system-mails/`, together with this work (`.context/` on `main` only).
- The follow-up added a changelog line under ErrorLog and a small change to `ErrorLog.php`, outside the original plan scope.
- Confirm the Breaking Changes entries when v7.9.0 is released.
