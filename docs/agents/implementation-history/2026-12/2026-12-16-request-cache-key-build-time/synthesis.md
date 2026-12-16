
## Synthesis

### Completion Status
- Date: 2026-12-16
- Status: COMPLETE
- Completed by: Standalone Developer Agent
- Research brief: none found at implementation time (the plan and brief were written after the fact)
- Archived in Ledger: 2026-12-16

### Outcome Summary

The request cache key no longer uses runtime reflection. A build step writes the hashed property list into each concrete request class as a generated constant, and the runtime reads it. A class without its own generated list fails hard when hashed.

### Implementation Summary
- `RequestCachePropertyResolver` holds the reflection rules (build time only); `RequestCacheKeysGenerator` discovers request classes by source scan and writes or checks the marker block in each class.
- `RequestCacheIdentity` reads `CACHE_HASH_PROPERTIES`, guarded by `CACHE_HASH_OWNER`, and throws `339014` for a class without its own block (including anonymous classes).
- Hooked into the framework build and the editor build (`composer generate-request-cache-keys`); the editor's test double was regenerated.
- Request fixtures that lived inside test files moved to `tests/AppFrameworkTestClasses/Connectors`.

### Documentation Updates
- Connectors README (Request Cache Identity), framework changelog and the v7.10.0 upgrade guide describe the build step and the new error. The editor dev-changelog notes the build step.
- The generated `.context` docs were refreshed by `composer build` and now describe the build-time approach.

### Verification Summary
- Tests run: full framework suite; editor Coma, Links and Pigeon suites and the editor drift test; the full editor suite; `composer build` in both repos (exit 0).
- Static analysis run: framework PHPStan (clean).
- Result: framework suite and PHPStan pass. The full editor suite has failures in Mail Forge rendering, a CoMa bundle vocabulary check and variable sources. Their causes (Mail Forge rendering, a CoMa vocabulary fixture, variable-source registration) are independent of request hashing; they were not compared against a baseline run.

### Code Insights
Compiled from `2026-12-16-request-cache-key-build-time.jsonl`.

#### Implementation Decisions
- [MEDIUM] (decision) RequestCacheIdentity: `CACHE_HASH_OWNER` (`self::class`) detects a subclass that inherited its parent's list, giving a hard failure without reflection.
- [MEDIUM] (decision) RequestCacheKeysGenerator: discovery scans source text and loads only candidates; `ClassHelper::findClassesInFolder` exhausted memory in the editor. An aliased import of a request class now fails the scan (`ERROR_ALIASED_REQUEST_CLASS`) instead of being skipped.
- [MEDIUM] (decision) tests/AppFrameworkTestClasses/Connectors: test-local request subclasses moved to the scanned fixture folder; anonymous ones only fail if their cache is enabled.

#### Follow-Up Items
- [LOW] (debt) tests/application/storage/logs/error: the `.trace` files are already git-ignored but have grown large (hundreds of MB locally) and flood broad greps; exclude the folder in searches or prune it periodically.

### Additional Comments
- Run `composer dumpautoload` in the editor after pulling framework changes, or its classmap misses the new generator classes.
