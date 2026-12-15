# Synthesis: System Mailer Repair - Rework 1

### Outcome Summary

The rework removed the deprecated Application\Mail\Mailer stub and the unused SystemMail::getSystemMailer(), and introduced SystemMail::escapeText() as the single HTML escaping helper, now used by the HTML mail template, TestMailSender and DeployCallbackMailBuilder. Subjects are collapsed to a single line, subject and preheader are escaped in the HTML layout, plain-text paragraphs keep their line breaks, the recipient getter returns an empty list for an undefined setting, and the deployment callback app name resolution is testable through a protected seam. All seven work packages passed every stage; the exit gate was verified by absolute results rather than a baseline diff because no pre-run baseline copy existed.

### Metrics

- Work packages: 7 of 7 COMPLETE; all active pipeline stages PASS (no failed pipelines, no rework).
- Tests: `composer test-filter -- SystemMail` 64 tests OK (138 assertions at WP-003); IndexerTests 6 OK; PlainTextRendering 6 OK; SendTest 5 OK.
- Static analysis: `composer analyze` 0 errors (one arrayValues.list error in SendTest was fixed in WP-007).
- Security: 0 issues across the security audits of WP-002, WP-003 and WP-007.
- Code review: 0 blocking, 0 fix-forward; 1 documentation-forward (resolved in WP-007).
- Coverage percentages were not recorded in the ledger.
- Known noise: one pre-existing PHP deprecation from Composer's EventDispatcher (spl_object_hash), unrelated.

### Failed Metrics and Blockers

None. The only caveat is process-related: the exit gate had no recorded baseline (see Deferred & Follow-Up Items).

### Strategic Recommendations

- A single shared escaping helper (SystemMail::escapeText(), ENT_QUOTES | ENT_SUBSTITUTE, UTF-8) removed the divergent escape copies; keep all future mail content escaping routed through it.
- A protected static seam plus a tiny stub subclass (getSystemNameConstant / UndefinedSystemNameMailBuilder) makes unreachable early-boot fallbacks testable without widening the public API (reviewer gold nugget).
- Removing an unreleased deprecation inside an already-breaking unreleased version avoids publishing and then retracting it.
- Normalizing the subject at the setter, with a bytewise fallback for invalid UTF-8, protects log lines, exception details, the HTML title and mail headers at once.

### Code Insights

**Developer**
- WP-002 (decision, medium): the spec regex alone produced a double space for "two\t end"; surrounding spaces are now absorbed in both the unicode and bytewise patterns so the acceptance example holds.
- WP-003 (improvement, low): button label and paragraph content are echoed unescaped in the HTML template; paragraphs are HTML by contract, the label is plain text.
- WP-006 (decision, low): added a public DEFAULT_APP_NAME constant for the 'Application' fallback.
- WP-007 (decision, medium): the exit gate was verified by absolute results because no baseline copy existed.
- WP-007 (debt, low): AGENTS.md sections 1 and 3 still said "1,650+" (since aligned).

**QA**
- WP-002 (edge-case): spaces-absorbing regex deviates from the literal WP pattern; covered by tests.
- WP-003 (edge-case): no test for invalid UTF-8 subject/preheader or the unescaped button label.
- WP-004 (edge-case): uppercase BR/P, repeated breaks and newline-adjacent breaks were verified manually but are not covered by tests.
- WP-005 (coverage-gap): the non-string branch of getSystemEmailRecipients() is untestable in-process; verified by code review only.

**Security Auditor**
- WP-003: low observations: unescaped button label, no URL scheme allow-list on MailButton, raw paragraph HTML by contract.
- WP-007: one low hardening observation: audit logging for the test mail trigger.

**Reviewer**
- WP-002: one over-long docblock line in setSubject() (cosmetic).
- WP-003 (maintainability): button label should use SystemMail::escapeText().
- WP-004: optional test for 3+ consecutive breaks.
- WP-005: optional style: SendTest uses an inline FQCN for AppConfig instead of a use import.
- WP-006 (gold-nugget): the seam pattern described above.

### Deferred & Follow-Up Items

| # | Source | Agent | Description | Type | Priority |
|---|---|---|---|---|---|
| 1 | WP-003 | Developer, Reviewer, Security Auditor | Escape the plain-text button label via SystemMail::escapeText() in html-email.php | deferred | low |
| 2 | WP-003 | Security Auditor | MailButton has no URL scheme allow-list | deferred | low |
| 3 | WP-003 | QA | Add tests for invalid UTF-8 subject/preheader rendering | deferred | low |
| 4 | WP-004 | QA, Reviewer | Add a test for 3+ consecutive br/p breaks and uppercase tags | deferred | low |
| 5 | WP-007 | Security Auditor | Audit logging for the test mail trigger | deferred | low |
| 6 | WP-007 | Developer, QA, Reviewer | Exit gate had no recorded baseline diff; verified by absolute results (accepted) | out-of-scope | low |
| 7 | WP-005 | QA | Non-string recipient branch is untested (constant always defined in the test process) | out-of-scope | low |
| 8 | WP-006 | Plan notes | The error_log() line in DeployCallbackBootstrap::_boot() stays untested (original Deferred Items row 3) | deferred | low |
| 9 | WP-005 | Reviewer | Optional: use import instead of an inline FQCN in SendTest | deferred | low |

### Next Steps

- Plan a small hardening follow-up: button label escaping, MailButton URL scheme allow-list, and the missing edge-case tests (items 1 to 4).
- Consider audit logging for the test mail trigger.
- When the v7.9.0 release is cut, confirm the changelog Breaking Changes entry for the Mailer removal.
- When a rework gate depends on a baseline, have the Planner or Manager capture the baseline copy before implementation starts.
