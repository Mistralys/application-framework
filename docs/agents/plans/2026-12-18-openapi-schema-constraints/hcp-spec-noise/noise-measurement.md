# HCP Editor OpenAPI Regeneration Noise: Measurement

- Date: 2026-12-18
- Repository: `hcp-editor/`, branch `feature-link-methods` (working tree modified, Composer DEV mode, framework symlinked)
- Generations: 10 back-to-back runs (`run-1` … `run-10`), about 4 seconds each. No new noise family appeared after run 2, so the stop rule (two consecutive runs adding nothing new) was met at run 4. Runs 6–10 were added for confidence, since each run is cheap.
- Extra data point: the working-tree `api/openapi.json` found at the start had been generated about 1.5 hours earlier. Diffed against run-10, it shows the same single family and nothing else.
- Raw files: `hcp-editor/tests/output/openapi-schema-noise/` (gitignored). `run-*.json`, `gen-*.log`, `diffs/` (committed allowlist and empty allowlist), `verify/` (this folder's allowlist), `original-working-tree-openapi.json`, `head-openapi.json` (`git show HEAD:api/openapi.json`, context only).

## Commands

```bash
cd hcp-editor
cp -p api/openapi.json tests/output/openapi-schema-noise/original-working-tree-openapi.json
# for K in 1..10:
composer generate-openapi-spec && cp api/openapi.json tests/output/openapi-schema-noise/run-K.json

# step 2: run-1 vs every run, and consecutive pairs (committed allowlist)
php tools/diff-openapi.php --baseline tests/output/openapi-schema-noise/run-1.json --current tests/output/openapi-schema-noise/run-K.json
php tools/diff-openapi.php --baseline tests/output/openapi-schema-noise/run-K.json --current tests/output/openapi-schema-noise/run-K+1.json

# full structural noise, nothing allowlisted (allowlist file holds {"entries":[]})
php tools/diff-openapi.php --baseline .../run-1.json --current .../run-K.json --allowlist <empty-allowlist.json>

# verification of this folder's allowlist
php tools/diff-openapi.php --baseline .../run-A.json --current .../run-B.json \
    --allowlist /Users/smordziol/Webserver/Workspaces/hcp-editor/FENRIR/application-framework/docs/agents/plans/2026-12-18-openapi-schema-constraints/hcp-spec-noise/noise-allowlist.json

# restore
cp -p tests/output/openapi-schema-noise/original-working-tree-openapi.json api/openapi.json
cmp api/openapi.json tests/output/openapi-schema-noise/original-working-tree-openapi.json
```

Generation logs contain no `WARNING` line. `ComposerScripts::generateOpenAPISpec()` catches failures and still exits 0, so a gate should check the log for this too.

## Summary per Location

| Location | Structural noise families | Not covered by the committed allowlist |
|---|---|---|
| `parameters` | 0 | 0 |
| `requestBody` | 0 | 0 |
| `responses` | 1 (N01) | 0 |
| `global` (outside `/paths`) | 0 | 0 |

With the committed allowlist, every pairwise diff (run-1 vs run-2…10, and each consecutive pair) exits 0 with no `[CHANGED]`, `[ADDED]` or `[REMOVED]` line. The only structural change in any pair is N01, which the committed entry already covers. With an empty allowlist, each pair reports exactly the two N01 pointers: one mail-ID key removed and one added.

## Noise Families

| ID | Location | Methods | Pointer pattern | Change type | Runs seen in | Cause | Allowlist entries covering it |
|---|---|---|---|---|---|---|---|
| N01 | responses | `GetMailExportBatch` | `/paths/api/GetMailExportBatch/post/responses/200/content/application/json/schema/properties/data/properties/jsonData/properties/{mailID}` | key disappeared (old ID) + key appeared (new ID) | 10 / 10 (every run differs from every other) | `GetMailExportBatchAPI::getExampleJSONResponse()` creates a mail through `APIExampleRecordGenerator` inside a transaction that is rolled back. The rollback does not reset `AUTO_INCREMENT`, so each generation uses up 27 mail IDs (25469, 25496, … 25712) and the example mail gets a new ID. `jsonData` is a map keyed by mail ID, and `SchemaInferrer::inferArraySchema()` turns map keys into `properties`, so the ID becomes a schema key. | Committed `tools/diff-openapi-allowlist.json`: `GetMailExportBatch` + `…/jsonData/properties/*`. Inherited through `extends`; no own entry needed. |

### Example-only noise (ignored by the tool, recorded for completeness)

The tool skips `example`/`examples`. A raw JSON comparison across the ten runs shows example value changes in about half of the methods. All are value changes of the same type: no key appears or disappears and no type changes, apart from the N01 keys inside `GetMailExportBatch`'s `example/jsonData`. Every change is in `responses/200/.../example`. They fall into these kinds:

- IDs of records the generator creates: `mailID`, `comtypeID`, `variableID`, `variationID`, `globalContentID`, `stubMailID`, `globalLinkID`, `snippetID`, `categoryID`, `comtypeCountryID`, `listVariableID`, `deletedPropertyIDs/*`, nested `communicationGroup/*`, and `countries/de/*`.
- `deepLinks/*` URLs that embed those IDs.
- Generated labels such as `comtypeName` in `CreateComtype`.
- Timestamps of generated records: `creationDate` and `lastModified` (`GetMailing`, `FindMailings`, `GetGlobalContent`, `FindGlobalContents`).

## Parameter and Request-Body Noise

**None.** No pointer under `/parameters/` or `/requestBody/` changed in any of the ten generations. This holds for structural changes, with or without the allowlist, and for the raw comparison including `example` keys. A schema scan of run-1 also found no data-derived node (null-only schema, item-less array, numeric property key) in any `parameters` or `requestBody` section. The step 1 `noise-parameter-pointers.txt` of the plan is therefore empty for the current state: step 20 needs no parameter-side noise entries, and any parameter-side change at the gate is a real change.

## Verification of `noise-allowlist.json`

`noise-allowlist.json` extends the committed allowlist by absolute path and has no entries of its own, because every measured family is already covered there. The tool accepts it: the `extends` path is absolute (`isAbsolutePath()`), and the `[ALLOWED]` lines carry the committed entry's reason, which proves the parent file was loaded.

| Pair | Exit | Allowed | Unallowed |
|---|---|---|---|
| run-1 vs run-2 … run-10 (each) | 0 | 2 | 0 |
| run-2 vs run-3, run-3 vs run-4, … run-9 vs run-10 (each) | 0 | 2 | 0 |

All 17 runs exit 0.

## Why the reported substructure churn did not show up

Back-to-back generations against an unchanged dev database are deterministic apart from N01. The generator creates its records in a rolled-back transaction and picks its inputs deterministically (for example the first available tenant). Schemas that are only inferred from examples change shape only when the data behind the example changes. These are the triggers, and none of them was present during the measurement:

1. **The dev database is shared by every workspace.** `CONFIG_DB_LOCAL_NAME = 'maileditor_pigeon'` is the same in FENRIR, STABLE, BIFROST, FREYA and ODIN, while the test databases are per workspace (`hcped_fenrir_editor_tests`). GUI work, migrations, or generations in another workspace between the step 1 baseline and the step 20 gate can change the records that list and detail examples read. PHPUnit runs use the separate tests connection, so plan steps 2 and 16 should not affect the dev DB.
2. **Data-dependent inference rules** in `SchemaInferrer`: `null` → `{nullable: true}` with no `type`; an empty array → `{type: array}` with no `items`; list `items` are inferred from the first element only; map keys become `properties`. When a record field moves between null and a value, or a list between empty and filled, a sub-schema appears or disappears. In run-1 these sites are all in `responses`. The heaviest are `GetGlobalContents`/`GetMailGlobalContents` `appliedFilters/*`, `GetGlobalVariables`/`GetMailVariables` (`parentListVariableID`, `unmatchedNames`, `nameHints`), `GetMailAudience`/`UpdateMailAudience` (`from`, `replyTo`, `headerLink*`), the mail-content family (`parentContentNR`, `globalContentID`, `contents`), `ValidateMail*` (`errors`/`warnings`/`notices`), `GetTenants` (`inactive`), `GetComtype` (`countries/de/date*`), and `GetMailExportBatch` (nested numeric keys `…/properties/1` under each mail).
3. **Silent example failure.** `ResponseConverter::buildSuccessResponse()` swallows any `Throwable` from `getExampleJSONResponse()`. The example and the whole inferred `data` schema then vanish for that method. Methods without an example at present are `CreateMailAudience`, `DescribeAdminAreas`, `DescribeCollections`, `GetComtypeCountryDocuments` and `GetOpenAPISpec`. At `HEAD` (09da8e696), `GetTextSnippet` also lacked one. That method was changed on this branch, so the comparison cannot tell noise from fix there.

For the plan's gate, these triggers matter only in `responses`, which step 20 already treats as noise. None reaches parameters or request bodies.

## Notes for the noise-fixing plan

- N01 is the only family that recurs on every generation. Keying `jsonData` by a stable placeholder in example mode, or emitting it as `additionalProperties`, would let the committed allowlist entry go.
- The shared `maileditor_pigeon` dev DB makes noise depend on activity in other workspaces. A pinned fixture dataset for example generation would remove the main source of the reported substructure churn.
- `SchemaInferrer`'s null, empty-array and first-item rules are where the churn enters. Declared response schemas, or merging over all list items, would make shapes independent of data.
- The silent catch in `ResponseConverter` hides failed examples. Logging them into the generation output would make a vanished sub-schema visible.
- The generation command exits 0 even when generation fails; only the `WARNING` line in its output shows it.
