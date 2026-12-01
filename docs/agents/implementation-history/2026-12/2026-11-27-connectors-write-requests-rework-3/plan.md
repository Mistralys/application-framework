# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.7.0

## Prior Project Context

- **Lineage:** `2026-11-23-connectors-write-requests` → `2026-11-25-connectors-write-requests-rework-1` → `2026-11-27-connectors-write-requests-rework-2`, all COMPLETE. This plan addresses the actionable items of the rework-2 synthesis (`docs/agents/implementation-history/2026-11/2026-11-27-connectors-write-requests-rework-2/synthesis.md`). 7.9.0 is still untagged, so every change lands in the 7.9.0 WIP changelog entry.
- **Strategic vision (mid-term):** improve test coverage, stricter typing, continue namespacing. Most steps here are coverage, a single-sourced string, or documentation in the Connectors module.
- **Standing rulings:** TLS on by default (Breaking-L); the runtime kill switch is a one-way app setting edited in `AppSettingsDevelMode` (no dedicated screen); framework gaps behind a consumer bypass are closed in the framework while the consumer migration stays in the consumer's own plan.
- **Insights used:** `97f39643-897a-4851-aa66-fee01fe4e813` (kill switch design, ends with "Deferred: no audit log when the setting is toggled"); `b4dd7505-a1d8-4e55-a36a-68ad011db479` (Loggable caches logging state per instance, PHPStan purity, named test doubles) shapes every new Connectors test.

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| 97f39643-897a-4851-aa66-fee01fe4e813 | Connectors TLS kill switch: wire only in BaseRequest::createTLSSettings(); it does not cover clients bypassing BaseRequest | The closing sentence "Deferred: no audit log when the setting is toggled" no longer holds: step 5 audits every change made through `AppSettingsDevelMode` into the message log. The wiring and the bypass limits stay accurate. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary

Rework of the Connectors write-requests project, addressing the actionable items in the rework-2 synthesis. It closes the deferred security observation with an audit trail: every change made through the developer app settings screen is recorded in the persisted message log, and values of registered boolean and numeric settings are validated, so a mistyped kill-switch value can no longer leave verification on while the operator believes it is off. It adds `HEAD` to the Connectors method registry, which closes the framework gap behind the Editor's link checker bypass. It single-sources the TLS log line so tests stop depending on message wording, makes the connector factory cache by resolved class instead of by spelling, fills the remaining test gaps (BOM edge cases, cached `null` problem, short ID versus full class name), and records the serialized-request trust-boundary reasoning and the kill-switch pointer in the documentation. Tagging 7.9.0, regenerating `.context/` and the Editor migration stay outside this plan (see Human Actions and Out of Scope). The user answered the HEAD question ("include it if it fits comfortably"); the generic-audit decision in step 5 follows the Planner's proposal, which was not contradicted.

## Architectural Context

- **App settings** — `src/classes/Application/AppSettings/` holds `AppSettingsRegistry` (typed definitions, `AppSettingDef::SETTING_TYPE_*`), `AppSettingsFilterCriteria` (a query object that also carries `addSetting()`/`deleteSetting()`), and `Admin/Screens/AppSettingsDevelMode.php`, the only UI write path. `src/classes/Application/Driver/DriverSettings.php` stores values as strings: `getBool()` is true only for the exact string `'true'`, and `set()` deletes on an empty value.
- **Audit log** — `Application_Messagelogs` (`src/classes/Application/Messagelogs/Messagelogs.php`), reached through `AppFactory::createMessageLog()`; entries are user-attributed, need a DB transaction, and are visible in `MessageLogDevelMode`. Precedents: `Renamer/Admin/Screens/Submode/ReplaceSubmode.php` (L153–L163), `Revisionable/Collection/BaseRevisionableCollection.php` (L599).
- **TLS** — `src/classes/Connectors/Request/TLSSettings.php` (value object with sources), `BaseRequest.php` (L1001–L1013 builds the log line inline; L1078 `createTLSSettings()`).
- **Method registry** — `src/classes/Connectors/Request/HTTPMethod.php` (`ALL`, `ALLOWS_BODY`, `getDefaultSuccessCodes()`); the docblock names `HEAD` and `OPTIONS` as anticipated. `BaseRequest` has `makeGET()`…`makeDELETE()` and `isGET()`…`isDELETE()`; `src/classes/Connectors/Connector/Method/` has one `Base{Verb}Method` class per verb. `CurlAdapter` (`src/classes/Connectors/Request/Adapter/CurlAdapter.php`) already treats `HEAD` as bodyless and leaves it to the base adapter.
- **Factory** — `src/classes/Connectors/Connectors.php`: `createConnector()` keys its instance cache on the given string.
- **Docs** — `src/classes/Connectors/README.md`, `docs/agents/project-manifest/constraints.md` ("Connectors", L602–L629), `docs/agents/project-manifest/testing.md` (live-HTTP table), `changelog.md`.

## Approach / Architecture

1. **Audited, validated app-setting writes.** New `Application\AppSettings\AppSettingWriter` owns the human write path: `validateValue(string $name, string $value): ?string` (an error message, or `null`), `write(string $name, string $value): bool` (returns whether the setting existed) and `delete(string $name): void`. Validation applies only to settings registered with a boolean (`'true'`/`'false'` only), integer or float type; unregistered keys and string settings accept anything ("shit in, shit out": only the typed cases where a wrong value silently does the wrong thing are guarded). Every write and delete adds a message-log entry in the category "Application settings", attributed to the current user. Values are written into the entry only for boolean, integer and float settings (old and new value); string and unregistered settings log the key and the action only, because the DeepL API key is a registered string setting and the log is readable in the UI. Severity is declarative: `AppSettingDef` gains an optional `warnWhenEnabled` flag, set in `AppSettingsRegistry::registerItems()` for the kill switch, and the writer logs a warning instead of an info entry when a flagged boolean setting is set to `true`. The writer never names a specific setting, so `Application\AppSettings` gains no dependency on Connectors beyond the registration the registry already holds. `AppSettingsDevelMode` uses the writer for submit and multi-delete, inside the transaction it already opens, so the setting and its audit entry commit together. The form-side validation is bound by a new `Application\AppSettings\Admin\AppSettingValueRule`: it adds a callback rule to the `value` element whose closure captures the `key` element and reads its filtered value at validation time, so the cross-field binding is one testable class rather than untested screen code.
2. **`HEAD` in the registry.** `HTTPMethod::HEAD` joins `ALL`, `ALLOWS_BODY` (false) and `getDefaultSuccessCodes()` (`200`, like `GET`). `BaseRequest` gains `makeHEAD()` and `isHEAD()`; a new `Connectors\Connector\Method\BaseHeadMethod` mirrors `BaseGetMethod`. No adapter change is needed. The Editor's link checker migration stays in the Editor.
3. **Factory cache by resolved class.** `createConnector()` resolves the class first, then keys the cache on the resolved class plus constructor arguments, so a short ID and the full class name share one instance.
4. **TLS log line single-sourced.** `TLSSettings` gains `describe(): string` (the "TLS verification: …" text) and a constant for the disabled-verification warning. `BaseRequest` logs those; tests compare against them instead of hand-copied fragments.
5. **Tests, docs, changelog** for the remaining synthesis items.

## Rationale

- The audit sits in a small service rather than in the screen because the screen cannot be unit-tested and the service can; its consumers are the screen's submit and delete paths today. The writer is also where the typed validation lives, so a future API or CLI write path reuses both audit and validation instead of copying them.
- Generic audit for every setting, not only the kill switch: the cost is one log call, it covers the DeepL proxy and key overrides that behave the same way (database overrides boot constants), and a kill-switch-only branch would be special-case code in a generic screen. The value-logging rule keeps secrets out.
- Boolean validation matters because `DriverSettings::getBool()` accepts only `'true'`: `1`, `TRUE` or `yes` are stored without error and the switch stays off. For a switch used in an emergency this is silent wrong behaviour, not a graceful failure, so a guard is warranted here, while untyped and string settings stay unvalidated.
- The warning severity is a flag on the definition, not a constant check in the writer (design review, Decision 4). A constant check would contradict the rationale above by adding a kill-switch special case to a generic writer, and would make `Application\AppSettings\AppSettingWriter` import a Connectors class. `AppSettingDef` already carries per-setting metadata, and the registry already imports the kill-switch constant to register it, so the flag lives where that dependency already exists. Current consumer: the kill switch. Growth: applications registering their own emergency switches through `RegisterAppSettingsEvent` opt in with the same flag via `addSettingBool()`.
- The form binding is its own class, `AppSettingValueRule` (design review, Decision 5). The rule on `value` needs the sibling `key`; a closure capturing the `key` element and calling `getValue()` at validation time reads the submitted, trimmed key (QuickForm2 applies filters in `getValue()`), independent of rule order. Keeping it out of the screen makes AC-06's "nothing stored" guarantee testable: the screen writes only inside `isFormValid()`, and the rule that makes the form invalid is covered by a form-path test built on `createTestFormable()`. Its consumer is the screen; a future write form for settings reuses it.
- `HEAD` fits because the registry was designed as a single change point and the adapter already supports the verb. It closes the framework gap behind `MailsCheckURLs` (a bypass the user wants closed at the source). `OPTIONS` has no consumer and stays out.
- The factory fix exists because connectors hold state; two spellings of one connector yielding two instances breaks the docstring promise "same arguments, same instance".
- `TLSSettings::describe()` is a current-consumer abstraction: `BaseRequest` and two test files. It removes the coupling named in the synthesis follow-up.
- The `TLSSettings::fromArray` hardening is rejected: the only unserialize path is `RequestCache::fetchResponse()` reading files the application wrote into its own storage, the framework never re-sends a restored request, and a missing CA file already fails with `339010`. Tampering requires write access to storage, a far worse compromise than a downgrade. The reasoning goes into the README so it is not re-litigated.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Audit scope | All changes made through the devel screen, via `AppSettingWriter` | (a) Kill switch only; (b) audit inside `DriverSettings::set()`/`delete()` | (a) adds a special case and leaves the DeepL overrides unaudited; (b) would log counters, caches and test writes, and leak secrets into the log. |
| Audit sink | Message log (`AppFactory::createMessageLog()`), transactional with the write | (a) Logger file only; (b) new audit table | (a) is not persisted or user-attributed; (b) duplicates an existing UI-visible facility. |
| Value logging | Booleans and numbers logged, strings and unknown keys not | (a) Log every value; (b) never log values | (a) leaks the DeepL API key; (b) loses the old/new state that makes a kill-switch audit useful. |
| Validation scope | Registered boolean/integer/float settings only | (a) No validation; (b) validate all settings against a schema | (a) leaves the silent `1`-is-off trap; (b) invents a schema for free-text settings. |
| Write logic home | New `AppSettingWriter` service; filter-criteria write methods untouched | (a) Put it in the screen; (b) make `AppSettingsFilterCriteria::addSetting()` audit | (a) untestable; (b) puts audit on a query object that tests and consumers call without a user context. |
| Kill-switch warning severity | Optional `warnWhenEnabled` flag on `AppSettingDef`, set at registration | (a) Constant check in `AppSettingWriter`; (b) always `addInfo()`, rely on the message text | (a) is the special case the audit-scope decision rejects, and makes the generic writer depend on a Connectors constant; (b) loses the first-class severity field of the message log. The flag costs one optional property and lets application switches opt in. |
| Cross-field form validation | `AppSettingValueRule`: callback rule on `value`, closure captures the `key` element, message set per failure via `$rule->setMessage()` | (a) Validate in `_handleActions()` after `isFormValid()` and set the element error; (b) rule on `key` reading `value` | (a) bypasses the rule pipeline and creates a second error path; (b) has the same binding problem mirrored. Both would leave the binding in untestable screen code. |
| HEAD | Add to the registry now | Leave for a later plan | The verb is a one-entry registry change with a named consumer (the Editor link checker); deferring keeps the Editor bypass justified. |
| Factory cache key | Resolved class + arguments | Keep the key; or normalize short ID to class name only in `connectorExists()` | The first leaves two instances per connector; the second does not touch instantiation. |
| Log text coupling | `TLSSettings::describe()` consumed by `BaseRequest` and tests | Keep literal fragments in tests | Fragments break on any wording change without a behaviour change. |
| Serialized TLS overrides | Document why no hardening | Validate or sign `tlsVerify`/`tlsCAFile` on restore | Signing protects a payload that never leaves the server and is only readable with storage write access. |

## Pattern Alignment

- Follows the **message-log audit** precedent (`ReplaceSubmode.php`, `BaseRevisionableCollection.php`): `AppFactory::createMessageLog()->addInfo(…)` with a translated category, inside a transaction.
- Follows the **namespaced service under the module folder** convention (`Application\AppSettings\`; `array()` syntax; `composer dump-autoload` after new files).
- Follows the **single registry** rule (`constraints.md` "Per-method facts live in the registry"): `HEAD` is added only in `HTTPMethod`.
- Follows the **one `Base{Verb}Method` per verb** pattern (`Connector/Method/BaseGetMethod.php`).
- Follows the **typed registry metadata** pattern: per-setting facts live on `AppSettingDef` (`src/classes/Application/AppSettings/AppSettingDef.php`), set in `AppSettingsRegistry::registerItems()`; the warning flag joins name, type and description.
- Follows the **dynamic rule message** pattern of `src/classes/Application/API/Clients/Keys/APIKeyRecordSettings.php` (L160–L177): empty default message, `$rule->setMessage()` before returning `false`.
- Follows the **form-rule test** pattern of `tests/AppFrameworkTests/UI/Forms/Validation/MinMaxInteger.php` with `ApplicationTestCase::createTestFormable()`.
- Follows the **overridable seam and test-double** patterns of rework-2 (`RecordingRequest`, `StaticTLSDefaults`) and the `getProblemType()` helper for PHPStan purity.
- Departure: none.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` | Write and delete logic sit in the screen, untested, with no audit and no value validation | Promoted to step 5 | The audit and the validation need a testable home; the screen is in the blast radius. |
| `src/classes/Application/AppSettings/AppSettingsFilterCriteria.php` `addSetting()`/`deleteSetting()` | Write methods on a query object; `deleteSetting()` deletes twice (driver, then a raw `DELETE`) | Rejected | Used by `AppSettingTest` and possibly by consumers; changing them is outside the screen's path. A docblock pointer to `AppSettingWriter` is added in step 5. The double deletion is not removed but carried over: `AppSettingWriter::delete()` performs both deletions, so routing the screen to the writer changes no deletion behaviour (step 5). |
| `src/classes/Application/AppSettings/AppSettingsRegistry.php` `registerItems()` | Hand-maintained list | Rejected | Unchanged from rework-2: self-registering settings are a separate refactor. Step 5 only sets the new flag on the kill-switch registration and threads it through `addSetting()`/`addSettingBool()`. |
| `src/classes/Application/AppSettings/AppSettingDef.php` | Carries name, type and description only; no way to declare that enabling a setting deserves a warning | Promoted to step 5 | Gives the writer's severity a declarative source instead of a hard-coded constant (design review, Decision 4). |
| `src/classes/Connectors/Request/BaseRequest.php` TLS log block (L1001–L1013) | Format defined inline, repeated as literals in tests | Promoted to step 4 | Closes the synthesis follow-up. |
| `src/classes/Connectors/Connectors.php` `createConnector()` | Cache identity is the spelling | Promoted to step 3 | Found during research; same area as the missing factory test. |
| `src/classes/Connectors/Request/HTTPMethod.php` | Registry, intended extension point | Promoted to step 2 | Adding a verb is the registry's purpose. |
| `src/classes/Connectors/Request/TLSSettings.php` `fromArray()` | Restores overrides without validation | Rejected | Reasoning in Rationale; documented in step 7. |
| `docs/agents/project-manifest/constraints.md` TLS bullet | Stops at boot settings | Promoted to step 7 | Agent-facing entry point for the seam and kill switch. |

## Detailed Steps

1. **Add `HEAD` to the method registry.**
   - `src/classes/Connectors/Request/HTTPMethod.php`: add `public const string HEAD = 'HEAD'`; insert it into `ALL` after `GET`; add `self::HEAD => false` to `ALLOWS_BODY`; add a `case self::HEAD` returning `ResponseCode::HTTP_OK` to `getDefaultSuccessCodes()`. Update the class docblock: only `OPTIONS` remains anticipated.
   - `src/classes/Connectors/Request/BaseRequest.php`: add `makeHEAD()` and `isHEAD()` next to the other verbs, with the same docblocks.
   - New file `src/classes/Connectors/Connector/Method/BaseHeadMethod.php`: `abstract class BaseHeadMethod extends BaseConnectorMethod`, `getHTTPMethod()` returns `HTTP_Request2::METHOD_HEAD`, same layout as `BaseGetMethod.php`.
   - Check that a `HEAD` response with an empty body is handled by `ConnectorResponse` the same way as the bodyless `204` of `test_patchWithNoContentSucceeds()`; fix at the source if not.
   - Run `composer dump-autoload`.
2. **Test `HEAD`.**
   - `tests/AppFrameworkTests/Connectors/HTTPMethodTest.php`: extend `test_getAll` (order with `HEAD` after `GET`), `provideAllowsBody` (`HEAD` → false) and the success-code provider (`HEAD` → `200`).
   - `tests/AppFrameworkTests/Connectors/ConnectorMethodTest.php`: add `test_headMethod_createsHeadRequest` using a named fixture extending `BaseHeadMethod`, asserting `getHTTPMethod()` is `HEAD` and the request is created with `isHEAD()`; add a `makeHEAD()`/`isHEAD()` assertion to the request tests.
   - `tests/application/request-tests/endpoint-echo.php`: a `HEAD` response never carries a body, so the JSON body cannot report what the endpoint received. Add two response headers, sent for every status before the `204` early exit: `X-Echo-Method` (the received `REQUEST_METHOD`) and `X-Echo-Content-Length` (the received `CONTENT_LENGTH`, or `0` when absent). Update the file docblock to describe them. The JSON body stays unchanged, so existing live tests are unaffected (audit, Minor 3).
   - `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php`: add `test_headRequestSucceeds` (group `live-http`, both adapters): the echo endpoint answers a `HEAD` with status `200`, the response body is empty, the `X-Echo-Method` response header is `HEAD`, and the `X-Echo-Content-Length` response header is `0` (the oracle for "no request body was sent").
3. **Cache connectors by resolved class.** In `src/classes/Connectors/Connectors.php` `createConnector()`, resolve the class (the `class_exists()` / `Connectors_Connector_` prefix branch) before computing the cache key, and key on `VariableHasher::create($class, $constructorArguments)`. Keep the `ClassNotExistsException` behaviour for unknown IDs, thrown before anything is stored, so an unknown ID never enters the cache (design review, Decision 7). Update the docblock to say that short ID and class name share an instance. Add `GeneralConnectorTest::test_createConnectorShortIDAndClassNameShareInstance`: `Connectors::createConnector('LegacyNamingConnector')` and `Connectors::createConnector(\Connectors_Connector_LegacyNamingConnector::class)` return the same instance.
4. **Single-source the TLS log text.**
   - `src/classes/Connectors/Request/TLSSettings.php`: add `public const string WARNING_VERIFICATION_DISABLED = 'WARNING: TLS verification is DISABLED for this request. The server certificate is not validated.'` and `describe(): string` returning the current "TLS verification: [x] (source: …), CA file: [y] (source: …)." text, built from the existing accessors.
   - `src/classes/Connectors/Request/BaseRequest.php` (L1001–L1013): log `$this->tlsSettings->describe()` and the constant.
   - `tests/AppFrameworkTests/Connectors/RequestSendingTest.php` `test_tls_logReportsBothSources` and `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php` `test_requestHonoursSwitch_endToEnd`: assert the log contains `$request->getTLSSettings()->describe()` and the warning constant, and the source constants (`TLSSettings::SOURCE_REQUEST`, `SOURCE_APP`, `SOURCE_KILL_SWITCH`) instead of copied text. Add `TLSSettingsTest::test_describe_reportsValuesAndSources` pinning the format once, in one place.
5. **Audit and validate app-setting writes.**
   - `src/classes/Application/AppSettings/AppSettingDef.php` (design review, Decision 4): add an optional fourth constructor parameter `bool $warnWhenEnabled = false`, stored in a property, and `isWarnWhenEnabled(): bool`. Docblock: meaningful for boolean settings only; when set, a change to `true` through `AppSettingWriter` is logged as a warning.
   - `src/classes/Application/AppSettings/AppSettingsRegistry.php`: pass `true` for `warnWhenEnabled` on the `KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION` registration (L88–L92); add an optional trailing `bool $warnWhenEnabled = false` to `addSetting()` and `addSettingBool()` and pass it through, so application-registered emergency switches can opt in. No other registration changes.
   - New file `src/classes/Application/AppSettings/AppSettingWriter.php` as described in Approach. Constructor takes an optional `?DriverSettings` and `?AppSettingsRegistry` for tests. Category text `t('Application settings')`. Messages state the key, the action (added, changed, deleted) and, for non-string typed settings, the old and new value. The entry is logged through `addWarning()` when the setting is registered, is of type boolean, `isWarnWhenEnabled()` is true and the new value is `'true'`; every other entry uses `addInfo()`. The writer references no individual setting constant. The registry lookup uses `idExists()` before `getByID()`. The writer requires an open transaction (`DBHelper::requireTransaction()`), like the revisionable precedent. `delete()` must preserve the full effect of today's screen path, `AppSettingsFilterCriteria::deleteSetting()` (L75–L87), which removes the setting twice: through `DriverSettings::delete()` and through a raw `DBHelper::deleteRecords()` on `app_settings` (audit, Minor 2). The writer reads the old value for the log entry, then performs both deletions itself: `DriverSettings::delete($name)` on its (injectable) settings instance, followed by `DBHelper::deleteRecords(AppSettingsFilterCriteria::TABLE_NAME, array(AppSettingsFilterCriteria::COL_DATA_KEY => $name))`, reusing the public constants rather than repeating the table and column names. It does not call `deleteSetting()`, because that method creates its own `Application_Driver::createSettings()` instance and would bypass the settings instance injected for tests. The docblock of `delete()` names `deleteSetting()` as the behaviour it mirrors.
   - New file `src/classes/Application/AppSettings/Admin/AppSettingValueRule.php` (design review, Decision 5): `final class AppSettingValueRule`, constructor takes an optional `?AppSettingWriter`; `applyTo(Application_Interfaces_Formable $formable, HTML_QuickForm2_Element $keyElement, HTML_QuickForm2_Element $valueElement): HTML_QuickForm2_Rule_Callback` calls `$formable->addRuleCallback($valueElement, $closure, '')`. The closure captures `$keyElement`, reads `(string)$keyElement->getValue()` at validation time (filters applied, so the trimmed key), calls `AppSettingWriter::validateValue($key, (string)$value)`, and on a non-null result calls `$rule->setMessage($result)` and returns `false` (pattern: `APIKeyRecordSettings.php` L160–L177). The writer's messages name the expected format (`true` or `false` for boolean settings, a number for integer and float settings).
   - `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php`: `createEditForm()` applies `AppSettingValueRule` to the `key` and `value` elements it creates; `_handleActions()` calls `AppSettingWriter::write()` inside its existing transaction and uses the return value for the "added"/"overwritten" message; `handle_multiDelete()` calls `delete()` per key. The write stays inside the existing `isFormValid()` gate (L90), which is what keeps a rejected value from being stored. The sidebar registry already shows the type per setting.
   - `src/classes/Application/AppSettings/AppSettingsFilterCriteria.php`: add a docblock note on `addSetting()`/`deleteSetting()` that the audited path is `AppSettingWriter`. No behaviour change.
   - New files `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php` and `tests/AppFrameworkTests/AppSettings/AppSettingValueRuleTest.php`; extend `tests/AppFrameworkTests/AppSettings/AppSettingTest.php` (see Test Plan).
   - Run `composer dump-autoload`.
6. **Close the remaining test gaps.**
   - `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php`: add `test_fromJSON_bomEdges` with a `#[DataProvider]`: BOM only → `null`; double BOM + object → `null`; BOM + whitespace + object → parses; whitespace + BOM + object → parses.
   - `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php`: add `test_exceptionGetProblemDetail_cachesNull`: an exception with a non-problem response returns `null`, the response body is then replaced in place by a valid problem body via `appendBody()`, and the second call still returns `null` (not parsed again); after `setResponse()` with the problem body the problem appears. Use the `getProblemType()` helper.
7. **Documentation.**
   - `src/classes/Connectors/README.md`: in "Emergency kill switch", add an *Audit trail* bullet (every change through `AppSettingsDevelMode` is logged in the message log with user and old/new value; enabling the switch is logged as a warning because its definition is registered with `warnWhenEnabled`; a non-boolean value is rejected; only `true` or `false` are accepted); extend "Trust boundary" with why `fromArray` is not hardened, stating the invariant "restored requests are never re-sent" explicitly as the premise, and that any change which re-sends a restored request must revisit this decision (design review, Decision 9); the supporting facts: cache files only, written by the app into its storage, tampering needs storage write access, a missing CA file fails with `339010`; mention `HEAD` in the supported methods line (L7) and the method class list (L105 area); in "Connector Factory", state that short ID and class name share one cached instance.
   - `docs/agents/project-manifest/constraints.md` "Connectors": extend the "Never set `ssl_verify_*` directly" bullet with `TLSDefaultsInterface`, `BaseRequest::createTLSSettings()` as the single wiring point (overrides must wrap or call the parent), and the kill switch with a link to the README section. In the "Per-method facts live in the registry" bullet nothing changes.
   - `docs/agents/project-manifest/testing.md`: add `test_headRequestSucceeds` to the `RequestMethodsLiveHTTPTest` row.
   - `src/classes/Connectors/module-context.yaml` (audit, Minor 1): add `HEAD` to the module description (L8, "supporting GET, HEAD, POST, PUT, PATCH, and DELETE methods") and to the "HTTP connector" keyword (L10, "GET/HEAD/POST/PUT/PATCH/DELETE"), matching the `HTTPMethod::ALL` order. This is the source of the method list; the generated `docs/agents/project-manifest/modules-overview.md` (L20) and `module-glossary.md` (L85) pick it up when `composer build` runs in the release flow (Human Action 1), so they are not hand-edited here.
   - `changelog.md` v7.9.0 WIP: add lines for `HEAD` support (`HTTPMethod::HEAD`, `makeHEAD()`, `BaseHeadMethod`), the connector factory instance sharing, the audit and validation of the devel screen's app-setting writes, and the optional `warnWhenEnabled` flag on `AppSettingDef` / `AppSettingsRegistry::addSettingBool()` for application-registered emergency switches. Add to "Breaking Changes" only if the factory fix changes observable behaviour for a consumer relying on two instances (a note, not a break). Keep the `WIP; UNRELEASED` marker.
8. **Exit gate.** Run `composer dump-autoload`, `composer test` (no new failures against the pre-run baseline), `composer analyze` (clean; `phpstan-baseline.neon` unchanged), and `composer test-group -- live-http` where a web server is available at `APP_URL` (record a skip with its reason otherwise). Do not run `composer build` or commit `.context/` on this feature branch.

## Dependencies

- Step 2 depends on step 1.
- Steps 1, 3, 4, 5 and 6 are independent of each other.
- Step 7 depends on steps 1, 3 and 5 (it documents them).
- Step 8 depends on all prior steps.
- **Work-package boundary:** step 5 is its own work package with QA, security-audit and code-review stages (it changes who can silently disable TLS verification and what is logged); the other steps may be grouped by area.
- `changelog.md`, the Connectors README and `constraints.md` are edited only in step 7, so no two work packages edit them concurrently.

## Required Components

- `src/classes/Application/AppSettings/AppSettingWriter.php` — **new**
- `src/classes/Application/AppSettings/Admin/AppSettingValueRule.php` — **new**
- `src/classes/Connectors/Connector/Method/BaseHeadMethod.php` — **new**
- `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php` — **new**
- `tests/AppFrameworkTests/AppSettings/AppSettingValueRuleTest.php` — **new**
- Modified: `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php`, `src/classes/Application/AppSettings/AppSettingsFilterCriteria.php`, `src/classes/Application/AppSettings/AppSettingDef.php`, `src/classes/Application/AppSettings/AppSettingsRegistry.php`, `src/classes/Connectors/Request/HTTPMethod.php`, `src/classes/Connectors/Request/BaseRequest.php`, `src/classes/Connectors/Request/TLSSettings.php`, `src/classes/Connectors/Connectors.php`
- Modified tests: `tests/AppFrameworkTests/AppSettings/AppSettingTest.php`, `tests/AppFrameworkTests/Connectors/{HTTPMethodTest,ConnectorMethodTest,RequestMethodsLiveHTTPTest,GeneralConnectorTest,RequestSendingTest,TLSKillSwitchTest,TLSSettingsTest,ProblemDetailTest,ProblemDetailAccessTest}.php`
- Modified test asset: `tests/application/request-tests/endpoint-echo.php`
- Docs: `src/classes/Connectors/README.md`, `src/classes/Connectors/module-context.yaml`, `docs/agents/project-manifest/constraints.md`, `docs/agents/project-manifest/testing.md`, `changelog.md`

## Assumptions

- The development branch `feature-connectors-write-requests` stays the target; 7.9.0 is unreleased, so no deprecation path is needed for changes to unreleased API.
- The test database supports the message log table (`app_messagelog`), as `MessagelogsTest` already relies on.
- `Application::getUser()` returns the logged-in user on the admin screen path.
- The kill-switch audit follows the user's generic-audit proposal; the user answered only the HEAD question.

## Constraints

- `array()` syntax throughout; `composer dump-autoload` after new files; PHPStan clean, baseline unchanged.
- Never commit `.context/` on this branch; do not run `composer build`.
- Message-log entries never contain values of string or unregistered settings.
- Tests that read logs enable logging before creating the request (insight `b4dd7505`).

## Out of Scope

- Tagging 7.9.0 and removing the WIP marker (human action).
- Migrating the Editor's `BaseComaWriteMethod` and `MailsCheckURLs` to the Connectors, and dropping their `ssl_verify_*` overrides (the Editor's own plan).
- `OPTIONS` support.
- Reaching clients that bypass `BaseRequest` with the kill switch (DeepL SDK, direct `HTTP_Request2`).
- Hardening or signing the serialized TLS overrides (decided against; documented).
- Reshaping `AppSettingsRegistry` into self-registering settings and the write methods on `AppSettingsFilterCriteria`.
- Audit of settings written by code (counters, caches) rather than through the screen.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Tag 7.9.0, remove the WIP marker, run `composer build` and commit the regenerated `.context/` and manifest tables (`modules-overview.md`, `module-glossary.md`) on `main` in the release flow | After the run | Releasing and tagging belong to the user. |
| 2 | Plan the Editor migration with the Planner in the Editor's repository (CoMa write requests onto the Connectors, link checker onto `HEAD` requests, removal of their `ssl_verify_*` overrides; a CA file instead of disabled verification) | After the run | A separate session in another repository that a person starts. |

## Acceptance Criteria

- AC-01: `HTTPMethod::HEAD` is a supported method without a body and with default success code `200`; `makeHEAD()`, `isHEAD()` and `BaseHeadMethod` exist, and a live `HEAD` request succeeds with an empty body.
- AC-02: `Connectors::createConnector()` returns the same instance for a short ID and for the fully qualified class name with the same arguments, and still throws `ClassNotExistsException` for an unknown ID.
- AC-03: The TLS log text and the disabled-verification warning are produced in one place (`TLSSettings`), and no test hard-codes their wording apart from the one format test.
- AC-04: Every write or delete of an app setting through `AppSettingsDevelMode` adds a user-attributed message-log entry, in the same transaction as the change; a delete through `AppSettingWriter` leaves no row in `app_settings`, as `AppSettingsFilterCriteria::deleteSetting()` does today.
- AC-05: Log entries contain old and new values only for boolean, integer and float settings; string and unregistered settings never have their values logged; enabling a boolean setting registered with `warnWhenEnabled` (the TLS kill switch) is logged as a warning, every other change as info, and `AppSettingWriter` references no individual setting constant.
- AC-06: A value that is not `true` or `false` is rejected for a registered boolean setting (form error, nothing stored), and non-numeric values are rejected for integer and float settings; unregistered and string settings accept any value. The form rule on `value` validates against the submitted, trimmed `key`.
- AC-07: BOM edge cases (BOM only, double BOM, BOM plus whitespace, whitespace plus BOM) have tests that pin the documented behaviour of `ProblemDetail::fromJSON()`.
- AC-08: A cached `null` problem detail on `ConnectorException` is not re-parsed, and is reset by the setters.
- AC-09: The Connectors README, `constraints.md`, `testing.md`, `changelog.md` and the Connectors `module-context.yaml` (method list only) describe the audit trail and validation, the `fromArray` rationale with its "never re-sent" premise, the defaults seam pointer, `HEAD`, and the factory instance sharing.
- AC-10: The exit gate passes: `composer test` with no new failures, `composer analyze` clean with an unchanged baseline, and the live-http group run or its skip recorded.

## Testing Strategy

Unit tests for the registry, the writer and the TLS description, the existing Connectors suites extended for the factory, BOM and cache gaps, and one live-HTTP test for `HEAD`. The writer is tested without the screen. The cross-field form binding is tested on a real form through `createTestFormable()` (`AppSettingValueRuleTest`), since AC-06's "nothing stored" guarantee rests on that rule failing inside the screen's existing `isFormValid()` gate; what remains for code review is only that the screen calls `AppSettingValueRule::applyTo()` and the writer, and the writer's transactional contract. Log-reading tests follow the rework-2 conventions.

## Test Plan

- `tests/AppFrameworkTests/Connectors/HTTPMethodTest.php` — `test_getAll`, `provideAllowsBody`, success-code provider include `HEAD` — AC-01
- `tests/AppFrameworkTests/Connectors/ConnectorMethodTest.php` — `test_headMethod_createsHeadRequest`; `makeHEAD()`/`isHEAD()` — AC-01
- `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php` — `test_headRequestSucceeds` (both adapters: status `200`, empty response body, `X-Echo-Method: HEAD`, `X-Echo-Content-Length: 0`) — AC-01
- Existing `RequestMethodsLiveHTTPTest` tests stay green after the echo endpoint gains its response headers (JSON body unchanged) — AC-01
- `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php` — `test_createConnectorShortIDAndClassNameShareInstance`; existing `test_createConnectorUnknownShortIDThrows` stays green — AC-02
- `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php` — `test_describe_reportsValuesAndSources` — AC-03
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php` — `test_tls_logReportsBothSources` asserts `describe()` and source constants — AC-03
- `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php` — `test_requestHonoursSwitch_endToEnd` asserts `describe()`, the warning constant and `SOURCE_KILL_SWITCH` — AC-03
- `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php` (new, transaction per test, `cleanUpTables` for `app_settings`; message log rolled back):
  - `test_write_addsAndLogs` — a new setting is stored and one log entry names the key, action and current user — AC-04
  - `test_write_changeLogsOldAndNewValue` — a boolean setting change logs old and new value — AC-04, AC-05
  - `test_write_stringSettingNeverLogsValue` — the registered DeepL key setting (and an unregistered key) logs the key but never the value — AC-05
  - `test_write_killSwitchEnableLogsWarning` — enabling `connectors_tls_verification_disabled` (registered with `warnWhenEnabled`) logs type `warning`; setting it back to `false` logs type `info` — AC-05
  - `test_write_unflaggedBooleanEnableLogsInfo` — enabling the registered, unflagged DeepL proxy boolean logs type `info` — AC-05
  - `test_delete_logsAndRemoves` — deletion removes the setting (`DriverSettings::exists()` is false) and logs it; a direct query on `app_settings` by `data_key` finds no row, pinning parity with `AppSettingsFilterCriteria::deleteSetting()` — AC-04
  - `test_validateValue_booleanRejectsNonTrueFalse` — provider: `true`, `false` accepted; `1`, `TRUE`, `yes`, empty rejected — AC-06
  - `test_validateValue_numericSettings` — integer and float validation — AC-06
  - `test_validateValue_unregisteredAndStringAcceptAnything` — AC-06
  - `test_write_requiresTransaction` — calling without a transaction fails fast — AC-04
- `tests/AppFrameworkTests/AppSettings/AppSettingTest.php` — `test_definition_warnWhenEnabled`: the kill-switch definition reports `isWarnWhenEnabled()` true, the DeepL proxy definition false, and a definition constructed without the flag defaults to false — AC-05
- `tests/AppFrameworkTests/AppSettings/AppSettingValueRuleTest.php` (new, pattern of `UI/Forms/Validation/MinMaxInteger.php`; `createTestFormable()` with a `key` text element carrying `addFilterTrim()` and a `value` textarea, rule applied through `applyTo()`, rule taken from `getRules()` and `validate()` asserted):
  - `test_booleanKeyRejectsInvalidValue` — key set to the kill-switch name, value `1`: the rule fails and its message equals the writer's `validateValue()` result — AC-06
  - `test_booleanKeyAcceptsTrue` — same key, value `true`: the rule passes — AC-06
  - `test_keyIsReadTrimmed` — key set to the kill-switch name with surrounding whitespace, value `yes`: the rule still fails, proving the trimmed key is resolved — AC-06
  - `test_unregisteredKeyAcceptsAnything` — unregistered key, value `yes`: the rule passes — AC-06
- `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php` — `test_fromJSON_bomEdges` (data provider) — AC-07
- `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php` — `test_exceptionGetProblemDetail_cachesNull` — AC-08
- Exit-gate runs — AC-09 (docs reviewed in code review), AC-10

## Documentation Updates

- `src/classes/Connectors/README.md` — audit trail (with the `warnWhenEnabled` warning) and validation bullets in "Emergency kill switch"; the `fromArray` rationale in "Trust boundary", naming "restored requests are never re-sent" as its premise; `HEAD` in the supported methods and method class list; the shared instance statement in "Connector Factory".
- `docs/agents/project-manifest/constraints.md` — extend the TLS bullet in "Connectors" with the defaults seam, `createTLSSettings()` and the kill switch.
- `docs/agents/project-manifest/testing.md` — `test_headRequestSucceeds` in the live-HTTP table row.
- `changelog.md` — v7.9.0 WIP lines for `HEAD`, the factory instance sharing, the audited and validated app-setting writes, and the `warnWhenEnabled` definition flag.
- `src/classes/Connectors/module-context.yaml` — `HEAD` in the module description and the "HTTP connector" keyword (the source of the method list in the generated manifest tables).
- `tests/application/request-tests/endpoint-echo.php` docblock — the new `X-Echo-Method` and `X-Echo-Content-Length` response headers.
- `AppSettingDef` and `AppSettingsRegistry::addSettingBool()` docblocks — the `warnWhenEnabled` flag (no Markdown documentation of the registry helpers exists to update).
- No change to `AGENTS.md` or `.context/`. The generated `modules-overview.md` and `module-glossary.md` are not hand-edited: they follow `module-context.yaml` when `composer build` runs in the release flow (Human Action 1), since `composer build` is not run on this branch.

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **Validation blocks a legitimate value** for a registered boolean setting that previously accepted free text | Only registered boolean/integer/float settings are validated; the error names the expected format; no existing registered boolean accepts other values (`getBool()` already ignores them). |
| **Secrets leak into the message log** | Values are logged only for typed non-string settings; a test pins that the DeepL key value never appears. |
| **Audit write fails and blocks an emergency toggle** | The audit is a normal DB insert inside the transaction the screen already uses; a failure rolls the setting back, which is visible to the operator. The fail-secure read path of the switch is unchanged. |
| **HEAD response handling differs from other bodyless responses** | Step 1 verifies against the bodyless-204 precedent and the live test covers both adapters. |
| **Factory change alters instance identity for existing consumers** | Instances were already per-spelling; sharing is the documented contract. A changelog note covers it. |
| **Form rule validates against the wrong key** (untrimmed, or read before submission) | `AppSettingValueRule` reads the `key` element through `getValue()` at validation time, which applies the trim filter; `test_keyIsReadTrimmed` pins it. |
| **The warning flag is set on a non-boolean setting** | The flag is documented as boolean-only and the writer checks the type before honouring it, so a misplaced flag has no effect rather than a wrong one. |
| **Echo endpoint cannot show a HEAD** | Step 2 adds `X-Echo-Method` and `X-Echo-Content-Length` response headers to the endpoint, a test-asset change only; the JSON body is unchanged, so existing live tests keep their oracle. |
| **Writer delete drops the raw `app_settings` delete** | Step 5 requires both deletions that `deleteSetting()` performs, and `test_delete_logsAndRemoves` queries `app_settings` directly. |

## Recommended Workflow
- **Workflow:** ledger
- **Rationale:** Distinct concerns (admin screen audit and validation, a new verb, factory and TLS refactors, tests, docs) with a security-relevant change that benefits from its own QA, security audit and review stages.
