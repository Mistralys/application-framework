# Plan — Request Cache Key: Build-Time Extraction

> **Retrospective plan.** This plan was written after the work was implemented, so the work can be archived in the ledger. It describes the work as delivered; nothing is left to implement. The synthesis (`synthesis.md`) and the insight log sit beside it.

## Plan Audit Cycles
- Audits: none — Plan Auditor v1.15.0
- Architectural Reviews: none — Plan Architect Reviewer v2.7.0

## Prior Project Context

- The HCP Editor plan `framework-v7-10-editor-adoption` replaced the hand-maintained cache hash list of `BaseRequest` with a reflection-derived identity (`RequestCacheIdentity`, `#[ExcludeFromCacheHash]`, `CacheHashSourceInterface`), computed at runtime on every hash. This plan keeps those rules and moves the reflection to build time.
- Insight `0f05132d-c99e-46cf-a21f-7daeabc412ed` (include-by-default identity with an explicit opt-out) still applies: the rule set is unchanged, only the moment of reflection moved.
- Insight `be48d190-6835-4871-83db-598d7075208c` (hash every validity-gating input) is honoured by the derived facts appended at runtime (live state, connector class, effective expected response codes).
- Insight `39ca30b5-fbb7-46a4-8147-d9475ca70ab4` (a check mode reuses the real generation path) shaped the drift check: `findOutdated()` runs the same `processClass()` path as `generate()`, without writing.
- Strategic vision (mid-term): more test coverage, stricter typing and a higher PHPStan level. The drift tests and the typed generated constants serve both.

## Summary

The request cache key (`BaseRequest::getCacheHash()`) no longer uses runtime reflection. A build step reflects over each concrete request class and writes the list of hashed properties into the class itself, as typed constants between marker comments. At runtime, `RequestCacheIdentity` reads that list; a class without its own generated list fails hard with error `339014`. The HCP Editor, the framework's only consumer, runs the same step in its build, and drift tests in both repositories fail when a request class was changed without rebuilding.

## Architectural Context

- **Connectors request layer** — `application-framework/src/classes/Connectors/Request/`. `BaseRequest` builds its cache identity in `getHashData()`, delegating to `RequestCacheIdentity::collect()` and appending derived facts. `URLRequest` and `MethodRequest` are the framework's concrete request classes. Properties opt out with `#[ExcludeFromCacheHash]` (`Attributes/ExcludeFromCacheHash.php`); objects describe their identity through `CacheHashSourceInterface` (`TLSSettings` implements it).
- **Composer build** — `application-framework/src/classes/Application/Composer/ComposerScripts.php`. `build()` runs a list of generator steps, each also exposed as its own composer script in `application-framework/composer.json`. Generators live in per-feature namespaces under `Application\Composer\` (`IconBuilder`, `KeywordGlossary`, `ModulesOverview`). `IconBuilder` rewrites source files in place between marker comments, which is the precedent for generated code living inside a hand-written class.
- **HCP Editor build** — `hcp-editor/assets/classes/Maileditor/Composer/ComposerScripts.php` runs the editor's build steps and delegates to framework helpers. The editor consumes the framework through a symlink (`hcp-editor/vendor/mistralys/application_framework`).

## Approach / Architecture

1. **Rules at build time.** `RequestCachePropertyResolver` (new, `Application\Composer\RequestCacheKeys`) holds the reflection rules: every non-static property of the class chain, parent private properties included, unless marked `#[ExcludeFromCacheHash]`; trait and static properties skipped; a redeclared property counted once and excluded if any declaration says so.
2. **Generation in place.** `RequestCacheKeysGenerator` (new, same namespace) finds concrete request classes in the given folders, asks the resolver for their keys, and writes a block between `/* START CACHE HASH PROPERTIES */` and `/* END CACHE HASH PROPERTIES */` holding two constants: `CACHE_HASH_OWNER = self::class` and `CACHE_HASH_PROPERTIES` (sorted `Declaring\Class::property` strings, the full resolved set including ancestors). It inserts the block at the top of the class body when absent and replaces only the block when present. `findOutdated()` runs the same path without writing, for drift tests.
3. **Discovery without loading.** Classes are found by scanning source text for `class X extends Y`, following parent short names from the framework's request classes, and loading only the candidates. An aliased import (`use ... as`) of a request class fails the scan (`ERROR_ALIASED_REQUEST_CLASS`), because it would hide subclasses.
4. **Runtime reads, never reflects.** `RequestCacheIdentity::collect()` reads `CACHE_HASH_PROPERTIES` and checks `CACHE_HASH_OWNER` against `get_class()`. Because constants are inherited, the owner check is what turns "subclass without its own list" into a hard failure (`ERROR_CACHE_KEYS_MISSING = 339014`), including anonymous classes. Values are read through a closure bound to the declaring class and normalised as before; unhashable objects still throw `ERROR_UNHASHABLE_PROPERTY = 339013`.
5. **Build hooks.** The framework's `ComposerScripts::build()` calls the new step; `doGenerateRequestCacheKeys(FolderInfo[] $folders)` is the public entry point that the editor's build calls with its own folders. Both repositories expose `composer generate-request-cache-keys`.

## Rationale

- **Build time over runtime.** The user prefers build-time extraction, a technique the framework already uses extensively. Reflection and the attributes stay, but the cost and the hidden rule set leave the request path; the hashed property list becomes visible in the class source and in git history.
- **In-class constants.** Keeping the list inside each class puts the data where a reader of the class sees it at once, follows the IconBuilder precedent of in-place generated code, and makes changes to the key reviewable in a normal diff. Guards (drift tests, owner check) make source changes by the build safe.
- **Fail hard instead of falling back.** A reflection fallback would bring back the runtime cost and hide a missed build. The user chose a hard failure; since builds run for every release, a missing block can only reach production if the build was skipped, and then it fails loudly instead of caching with the wrong key.
- **Owner constant.** Without it, an inherited parent list would silently be used for a subclass whose added property is missing from the key: exactly the wrong-hit failure the include-by-default design exists to prevent.
- **Full list per class.** Each concrete class lists all of its keys, ancestors included, so the identity is readable in one place and needs no merging at runtime.
- **Text-scan discovery.** `ClassHelper::findClassesInFolder` loads every class in a folder and exhausted the 128M PHPUnit memory limit in the editor. Scanning text and loading only candidates keeps the step cheap; the aliased-import failure closes the one gap that text discovery has.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| When the property list is derived | At build time, by reflection | Runtime reflection on each hash (the previous state), with or without a per-request memo cache | Build time removes reflection from the request path and makes the key visible; the cost is a build step and a drift test, both of which the framework already relies on. |
| Where the generated list lives | Typed constants inside each concrete request class, between marker comments | A single generated registry file (class to keys map) outside the classes; a generated sidecar class per request | In-class data is visible where the class is read and diffs with it; a central file keeps classes clean but hides the key and adds a lookup and a second artefact to keep in sync. |
| Behaviour when a class has no list | Hard failure (`339014`) | Fall back to runtime reflection; hash with the parent's list | A fallback hides a missed build and reintroduces runtime reflection; the parent's list can produce wrong cache hits. |
| Detecting an inherited list | `CACHE_HASH_OWNER = self::class` compared to `get_class()` | Reflection on the constant's declaring class at runtime; `final` constants | The owner constant needs no reflection; `final` constants would forbid the subclass from declaring its own list. |
| Class discovery | Source text scan, loading only candidates; aliased imports fail | `ClassHelper::findClassesInFolder` (load all classes); composer classmap plus `is_subclass_of` | Loading everything exhausted memory in the editor; the text scan is cheap and its one blind spot (aliases) is made a build error. |
| Test request classes declared inside test files | Moved to `tests/AppFrameworkTestClasses/Connectors` | Adding the test folders to discovery; excluding test classes from the fail-hard rule | Moving them makes them discoverable like any other class without special cases in the generator or the runtime. |

## Pattern Alignment

- Follows in-place generated code between marker comments — `application-framework/src/classes/Application/Composer/IconBuilder/IconBuilder.php`.
- Follows per-feature generator namespaces under `Application\Composer\` — `application-framework/src/classes/Application/Composer/KeywordGlossary/`, `.../ModulesOverview/`.
- Follows one static `ComposerScripts` method per build step, each exposed as a composer script — `application-framework/composer.json`.
- Follows editor build steps that delegate to framework helpers — `hcp-editor/assets/classes/Maileditor/Composer/ComposerScripts.php`.
- Follows error codes as `public const int ERROR_*` on the throwing class — `application-framework/src/classes/Connectors/Request/RequestCacheIdentity.php`.
- Follows shared test classes under `tests/AppFrameworkTestClasses/{Module}`.
- Departure: generated code inside hand-written classes of a different module (Connectors) rather than inside the generator's own output files. Justified by the user's preference for keeping the data visible in the class, with the IconBuilder precedent and drift tests as guards.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `application-framework/src/classes/Connectors/Request/RequestCacheIdentity.php` | Reflected over the class chain on every hash; rules mixed with runtime reading | Promoted to steps 1 and 3 | Rules moved to `RequestCachePropertyResolver`; the runtime class only reads the generated list. |
| `application-framework/src/classes/Connectors/Request/URLRequest.php`, `MethodRequest.php` | Hand-written `_getHashData()` overrides duplicated what the property list now covers | Promoted to step 6 | Overrides removed; `_getHashData()` is an optional hook in `BaseRequest`. |
| Request classes declared inside framework test files | Invisible to the generator | Promoted to step 7 | Moved to `tests/AppFrameworkTestClasses/Connectors`. |
| `application-framework/src/classes/Application/Composer/ComposerScripts.php` `build()` | Hand-maintained list of build steps | Rejected | Every generator is listed there; a self-registering step registry would be a framework-wide build refactoring outside this work's blast radius. |
| Anonymous request subclasses in framework tests | Cannot carry a generated block | Rejected | They only fail when their cache is enabled, and no production code uses anonymous request classes. |
| Single-line class bodies (`class X extends URLRequest { }`) | Inserted block could be glued before the closing brace | Promoted to step 2 | The generator now puts the block on its own lines; covered by `test_insertsBlockIntoOneLineEmptyClass`. |

## Detailed Steps

1. **Resolver.** Add `application-framework/src/classes/Application/Composer/RequestCacheKeys/RequestCachePropertyResolver.php` (new) with `resolve(string $class) : array`, carrying the reflection rules previously in the runtime identity class.
2. **Generator.** Add `application-framework/src/classes/Application/Composer/RequestCacheKeys/RequestCacheKeysGenerator.php` (new): source-scan discovery from the framework request classes, aliased-import failure, marker block insertion (including into one-line class bodies) and replacement, `generate()`, `findOutdated()`, `processClass()`. Error codes from base 99914: `9991401` class file not found, `9991402` end marker missing, `9991403` class declaration not found, `9991404` write failed, `9991405` start marker missing, `9991406` aliased request class.
3. **Runtime identity.** Rework `application-framework/src/classes/Connectors/Request/RequestCacheIdentity.php` to read `CACHE_HASH_PROPERTIES`, guarded by `CACHE_HASH_OWNER`; throw `339014` when a class has no list of its own; keep value normalisation and `339013`.
4. **Framework build hook.** In `application-framework/src/classes/Application/Composer/ComposerScripts.php`, add `generateRequestCacheKeys()` (scans `src/classes`, `tests/application/assets/classes`, `tests/AppFrameworkTestClasses`) and the public `doGenerateRequestCacheKeys(array $folders)`; call it from `build()`. Add the `generate-request-cache-keys` script to `application-framework/composer.json`.
5. **Editor build hook.** In `hcp-editor/assets/classes/Maileditor/Composer/ComposerScripts.php`, add `generateRequestCacheKeys()` (folders `assets/classes`, `tests/MailEditorTestClasses`) and call it from `build()`; add the script to `hcp-editor/composer.json`.
6. **Generated blocks.** Run the generator: blocks written into `URLRequest`, `MethodRequest` (whose `_getHashData()` overrides are removed), `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`, the framework fixtures, and `hcp-editor/tests/MailEditorTestClasses/Coma/StubWriteRequest.php`.
7. **Test fixtures.** Move request subclasses declared inside framework test files into `application-framework/tests/AppFrameworkTestClasses/Connectors/` (`IdentityBaseRedeclaringRequest`, `IdentityChoice`, `IdentityExcludedRequest`, `IdentityHashSource`, `IdentityObjectRequest`, `IdentityPropertyRequest`, `IdentityRedeclaringRequest`, `IMUsedRecordingRequest`, `RequestSendingTestRequest`) and update `application-framework/tests/AppFrameworkTests/Connectors/RequestSendingTest.php` to use them.
8. **Tests.** Add the generator, drift and runtime guard tests listed in the Test Plan.
9. **Documentation.** Update the documents listed under Documentation Updates and refresh the generated `.context` docs via `composer build` in both repositories.
10. **Verification.** Run the framework test suite and PHPStan, the editor suites and drift test, and `composer build` in both repositories.

## Dependencies

- Step 2 depends on step 1; step 3 depends on step 2's constant names (`RequestCacheIdentity::CONSTANT_OWNER`, `CONSTANT_PROPERTIES`).
- Steps 4 and 5 depend on step 2; step 6 depends on steps 4 and 5; step 7 precedes the generator run in step 6 for the fixtures.
- Steps 8 to 10 depend on steps 1 to 7.

## Required Components

- `application-framework/src/classes/Application/Composer/RequestCacheKeys/RequestCachePropertyResolver.php` (new)
- `application-framework/src/classes/Application/Composer/RequestCacheKeys/RequestCacheKeysGenerator.php` (new)
- `application-framework/src/classes/Connectors/Request/RequestCacheIdentity.php`
- `application-framework/src/classes/Connectors/Request/BaseRequest.php`, `URLRequest.php`, `MethodRequest.php`
- `application-framework/src/classes/Connectors/Request/Attributes/ExcludeFromCacheHash.php`, `CacheHashSourceInterface.php`
- `application-framework/src/classes/Application/Composer/ComposerScripts.php`, `application-framework/composer.json`
- `application-framework/tests/AppFrameworkTestClasses/Connectors/` (new folder)
- `hcp-editor/assets/classes/Maileditor/Composer/ComposerScripts.php`, `hcp-editor/composer.json`
- `hcp-editor/tests/MailEditorTestClasses/Coma/StubWriteRequest.php`

## Assumptions

- The editor's framework dependency was already a local symlink to the workspace checkout (`hcp-editor/vendor/mistralys/application_framework`), so no symlink switch step was needed.
- Builds run for every release, so generated blocks are current in every shipped version (user statement).
- Only the HCP Editor uses the framework (user statement).
- Anonymous request classes are not used in production (user statement).

## Constraints

- No runtime reflection for the cache identity; no fallback when the generated list is missing (user decision).
- Generated code must stay between the marker comments; the surrounding source is never touched.
- Discovery must not load every class of a folder (editor memory limit).

## Out of Scope

- The separate Connectors work in the same framework working tree (credential header redaction in `ConnectorException`, `MediaType`, TLS and app-settings changelog items) — it belongs to the Connectors review-fix work, not to this feature.
- Supporting anonymous request classes in the cache — they cannot carry a generated block, and none are used in production.
- Comparing the editor test failures against a baseline run — the failures (Mail Forge rendering, a CoMa vocabulary fixture, variable-source registration) do not involve request hashing; a baseline run was not part of this work.
- A self-registering build step list in `ComposerScripts::build()` — a framework-wide build refactoring outside this work's blast radius.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Review and commit the changes in both repositories, keeping the separate Connectors work in its own commits | After the run | The user manages version control |
| 2 | Release the framework version that carries this change and raise the HCP Editor's framework constraint to it | After the run | Releases and consumer constraint changes belong to the user |
| 3 | Run `composer dumpautoload` in the editor after pulling the framework changes elsewhere | After the run | Environment-specific; the classmap otherwise misses the new generator classes |

## Acceptance Criteria

- AC-01: No reflection is used at runtime to determine a request's cache identity; `RequestCacheIdentity` reads the generated `CACHE_HASH_PROPERTIES` constant.
- AC-02: Hashing a request class without its own generated block (including an anonymous class, or a subclass inheriting its parent's block) throws `ConnectorsException` with code `339014`.
- AC-03: Unhashable object values still throw `339013`; scalars, arrays, enums and `CacheHashSourceInterface` objects hash as before.
- AC-04: `RequestCacheKeysGenerator` inserts the block into classes without one, replaces only the block in classes with one, leaves the rest of the file unchanged, is idempotent, skips abstract classes and `BaseRequest`, and finds direct and transitive subclasses.
- AC-05: Missing start or end markers and aliased imports of request classes fail the generator with their dedicated error codes (`9991401` to `9991406`).
- AC-06: `composer build` and `composer generate-request-cache-keys` regenerate the blocks in both repositories, and `composer build` exits 0 in both.
- AC-07: Drift tests in the framework and the editor fail when any request class's generated block is outdated or missing.
- AC-08: The framework test suite and PHPStan pass.
- AC-09: The Connectors README, framework changelog, v7.10.0 upgrade guide and editor dev-changelog describe the build step and the new error.

## Testing Strategy

Unit tests cover the generator on temporary fixture files (insertion, replacement, failures, discovery) and the runtime identity on fixture request classes (identity rules, guard failures). Drift tests in both repositories run the real generator in check mode over the real folders. The full framework suite, PHPStan, the editor suites and `composer build` in both repositories form the integration check.

## Test Plan

- `application-framework/tests/AppFrameworkTests/Composer/RequestCacheKeys/RequestCacheKeysGeneratorTest.php` — `test_insertsBlockIntoEmptyClass`, `test_insertsBlockIntoOneLineEmptyClass`, `test_listsSubclassProperties`, `test_secondRunChangesNothing`, `test_staleBlockIsReplacedAndSurroundingCodeKept`, `test_dryRunReportsWithoutWriting`, `test_blockGoesIntoTheNamedClassOnly`, `test_baseRequestIsNeverGenerated`, `test_findsDirectAndTransitiveSubclasses` — AC-04.
- Same file — `test_endMarkerWithoutStartMarkerFails`, `test_startMarkerWithoutEndMarkerFails`, `test_aliasedRequestImportFailsTheScan`, `test_unrelatedAliasIsIgnored` — AC-05.
- `application-framework/tests/AppFrameworkTests/Composer/RequestCacheKeys/RequestCacheKeysDriftTest.php` — `test_generatedPropertiesAreUpToDate` over the framework folders — AC-07.
- `hcp-editor/tests/MailEditorTests/Composer/RequestCacheKeysDriftTest.php` — `test_generatedPropertiesAreUpToDate` over the editor folders — AC-07.
- `application-framework/tests/AppFrameworkTests/Connectors/RequestCacheIdentityTest.php` — `test_classWithoutOwnGeneratedPropertiesFails`, `test_anonymousClassFails` — AC-01, AC-02.
- Same file — `test_unhashableObjectPropertyThrows`, `test_objectInsideArrayPropertyThrows`, `test_hashSourcePropertyContributesItsData`, `test_enumPropertyContributesCase`, `test_subclassPropertyIsIncludedByDefault`, `test_parentPrivatePropertiesAreIncluded`, `test_excludedPropertyIsIgnored`, `test_redeclaredExcludedPropertyStaysExcluded`, `test_identicalFreshRequestsShareHash`, `test_eachIdentitySetterChangesHash`, `test_runtimeStateDoesNotChangeHash`, `test_methodRequestNameAffectsHash`, `test_connectorClassAffectsHash` — AC-01, AC-03.
- `application-framework/tests/AppFrameworkTests/Connectors/RequestSendingTest.php` — sending tests pass against the moved `RequestSendingTestRequest` fixture — AC-08.
- Full framework suite and PHPStan — AC-08. `composer build` in both repositories — AC-06.
- Documentation review of the files under Documentation Updates — AC-09.

## Documentation Updates

- `application-framework/src/classes/Connectors/README.md` — new "Request Cache Identity" section.
- `application-framework/changelog.md` — Connectors entry on the generated property list and `339014`.
- `application-framework/docs/upgrade-guides/upgrade-v7.10.0.md` — `_getHashData()` no longer abstract, `339013`, generated constants, `doGenerateRequestCacheKeys()`, drift-test recommendation.
- `hcp-editor/dev-changelog.md` — Build entry for `generate-request-cache-keys`.
- Generated `.context` docs in both repositories — refreshed by `composer build`.

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | Prune or exclude the large `.trace` files under `application-framework/tests/application/storage/logs/error` | Insight log, follow-up item | Already git-ignored; unrelated to request hashing | Reconsider if broad searches keep being flooded, e.g. by cleaning in test teardown |

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **A request class is changed without rebuilding** | Drift tests fail in both repositories; at runtime the owner check throws `339014` instead of hashing with a wrong list. |
| **A subclass is hidden from discovery by an aliased import** | The generator fails the scan with `9991406`. |
| **Generator corrupts hand-written code** | Only the marker block is rewritten; missing markers fail the run; covered by `test_staleBlockIsReplacedAndSurroundingCodeKept`. |
| **Cache entries miss once after upgrade** (proxy, timeout, adapter now in the key) | Documented in the changelog and the v7.10.0 upgrade guide. |
| **Editor classmap misses the generator classes after a pull** | `composer dumpautoload` noted in the synthesis and Human Actions. |

## Recommended Workflow
- **Workflow:** standalone
- **Rationale:** The work was delivered in a single standalone developer session within established build-generator patterns, and it is archived as a completed standalone plan.
