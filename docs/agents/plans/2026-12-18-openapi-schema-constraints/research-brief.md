
# Research Brief

Prepared 2026-12-18 when the plan was finalized. The first draft of `plan.md` was written without a brief; every fact it relied on was re-checked against the source and is recorded here, together with the facts the check added. Paths are relative to the `application-framework` repository root unless stated otherwise. Branch at research time: `feature-api-search-support` (changelog WIP v7.11.0, "API Search Bricks").

## Scope Sketch

- OpenAPI generation — `src/classes/Application/API/OpenAPI/` — modification (`ParameterConverter`, `TypeMapper`)
- Parameter validation — `src/classes/Application/API/Parameters/Validation/` — modification + new code (constraint interface, merger, minimum/maximum validations)
- OpenAPI generation diagnostics — `OpenAPIGenerator`, `MethodConverter`, `APIManager::generateOpenAPISpec()`, both `ComposerScripts` — modification (added with the review integration)
- Parameter base and types — `src/classes/Application/API/Parameters/BaseAPIParameter.php`, `Parameters/Type/` — modification
- API bricks with hand-rolled checks — `src/classes/Application/API/Traits/` (search, pagination, sort) — modification
- Tests — `tests/AppFrameworkTests/API/OpenAPI/`, `tests/AppFrameworkTests/API/Parameters/`, `tests/AppFrameworkTests/API/Traits/` — modification + new code
- Documentation — module READMEs, `changelog.md`, `docs/agents/project-manifest/constraints.md` — modification
- Origin — HCP Editor `docs/agents/plans/2026-12-18-content-discovery-apis-ms04-global-variables-rework-1/synthesis.md`
- HCP Editor as testing ground — `hcp-editor/` (DEV mode, framework symlinked) — modification (two hand-rolled checks, spec diff tooling, tests, regenerated `api/openapi.json`)

## Area: OpenAPI generation

### Verified References
- `src/classes/Application/API/OpenAPI/ParameterConverter.php` (L38–L209): `convertParameter()` returns a header/query parameter object (`buildOpenAPIParam()`, L135–L149) or a JSON body property (`buildSchemaProperty()`, L157–L166); both call private `buildTypeSchema()` (L174–L192), so one change there covers all three locations. `buildTypeSchema()` = `TypeMapper::mapType($param->getTypeLabel())`, then `default` when `getDefaultValue() !== null`, then `enum` from `getSelectableValues()` when the param is a `SelectableValueParamInterface` — emitted unconditionally, even when empty.
- `ParameterConverter` class docblock (L22–L26) says query parameters belong to "a method implementing `RequestRequestInterface`"; the code (L70–L74) uses `query` for every non-header parameter on a method that is not a `JSONRequestInterface`. The `convertParameter()` docblock (L53) lists the body property keys `{type, format?, description?, enum?, default?}`.
- `src/classes/Application/API/OpenAPI/TypeMapper.php` (L22–L117): label constants `TYPE_LABEL_*` (L24–L37); `mapType()` switch; `ID List` → `{type: array, items: {type: integer}}`; unknown labels fall back to `{type: string}`. No constant or case for `String List`.
- `src/classes/Application/API/OpenAPI/README.md`: TypeMapper label table (L49–L76); "Enum / selectable values" (L288–L291); "Default values" (L293–L296); "Known limitations (future work)" for ParameterConverter (L319–L327) lists (1) an empty `getSelectableValues()` yields the invalid `enum: []`, (2) the misleading `RequestRequestInterface` docblock reference.
- `src/classes/Application/API/OpenAPI/module-context.yaml`: keyword list per class; documents built from `README.md` and `*.php` via file patterns — new classes in the folder are picked up without editing the file list.
- `src/classes/Application/API/OpenAPI/MethodConverter.php` (L142–L146): cross-parameter rules are already documented as `x-validation-rules`.

### Established Patterns
- Optional capability interface checked with `instanceof` in the converter — `src/classes/Application/API/Parameters/ValueLookup/SelectableValueParamInterface.php` (extends `APIParameterInterface`), consumed in `ParameterConverter::buildTypeSchema()`.
- Vendor extension keys where no JSON Schema keyword exists (`x-format: md5`) — `TypeMapper.php` L93–L97.

### Structural Observations
- `ParameterConverter::buildTypeSchema()`: grows by one `if` block per schema source; no seam for additional constraint sources.
- `ParameterConverter::buildTypeSchema()`: emits `enum: []` for an empty selectable list (documented known limitation).
- `ParameterConverter` class docblock: misleading `RequestRequestInterface` reference (documented known limitation).
- `TypeMapper::mapType()`: compares against English labels, while every parameter's `getTypeLabel()` returns a translated `t('…')` string (`Type/IntegerParameter.php` L29, `Type/StringListParameter.php` L64, etc.); generation therefore relies on the default (English) locale.
- `TypeMapper`: `String List` missing; such parameters are documented as `{type: string}`. Since `StringListParameter::getDefaultValue()` always returns an array, they are also emitted with `default: []` under `type: string`, which is self-contradictory.
- `TypeMapper`: `Clearable string` (`Type/ClearableStringParameter.php` L40) has no case and reaches `string` through the fallback — correct output, implicit mapping.

### Constraints
- OpenAPI 3.1 / JSON Schema 2020-12: `enum` must be a non-empty array (README L321–L323); `maxLength` counts characters (code points), matching `mb_strlen()` in `MaxLengthValidation`.

## Area: Parameter validation

### Verified References
- `src/classes/Application/API/Parameters/Validation/ParamValidationInterface.php` (L10–L23): `validate(int|float|bool|string|array|null $value, OperationResult $result, APIParameterInterface $param) : void`; codes `VALIDATION_*` 183501–183509 (`VALIDATION_MAX_LENGTH_EXCEEDED = 183507`). 183510 is unused in the framework and HCP Editor sources.
- `Validation/BaseParamValidation.php` (L23–L25): empty abstract class, documented as a pure type anchor.
- `Validation/Type/MaxLengthValidation.php` (L29–L65): private `int $maxLength`, constructor `(int $maxLength)`; skips `null`, `''` and non-strings; `mb_strlen()`; fixed code `VALIDATION_MAX_LENGTH_EXCEEDED`.
- `Validation/Type/EnumValidation.php` (L12–L72): `VALIDATION_INVALID_VALUE = 183201`; private `array $allowedValues` (int|float|string|bool, order kept); constructor rejects other types with `APIParameterException::ERROR_INVALID_PARAM_CONFIG`; skips `null`; strict `in_array()`; fixed code.
- `Validation/Type/RegexValidation.php` (L12–L60): private PCRE `$regex`; skips `null` and `''`.
- `Validation/Type/CallbackValidation.php` (L11–L44): skips `null` before calling the callback.
- `Validation/Type/RequiredValidation.php`, `ValueExistsCallbackValidation.php`: no schema equivalent beyond `required`.
- `src/classes/Application/API/Parameters/APIParameterException.php` L13: `ERROR_INVALID_PARAM_CONFIG = 183103`.
- `vendor/mistralys/application-utils-core/src/RegexHelper/RegexHelper.php`: `REGEX_URL` (L13, multi-line `\A(?:^…`), `REGEX_ALIAS` (L37, `\A…\Z`), `REGEX_LABEL` (L73, `/iu`), `REGEX_FILENAME` (L89, `/m`, `\z`) — PCRE delimiters, flags and anchors that ECMA-262 does not share.

### Established Patterns
- Validators live in `Parameters/Validation/Type/`, extend `BaseParamValidation`, skip `null`, and report one error code.

### Structural Observations
- `MaxLengthValidation`, `EnumValidation`: error code fixed, so bricks needing their own documented code re-implement the check in a callback (see Traits area).
- No validation knows how to describe itself; the converter has no way to read any of them.

### Constraints
- Existing codes are public API (documented in parameter descriptions and asserted by tests).

## Area: Parameter base and types

### Verified References
- `src/classes/Application/API/Parameters/APIParameterInterface.php` (L33–L120): `getTypeLabel()`, `getDefaultValue()`, `validateBy()`, `validateByCallback()`, `validateByEnum()`, … — no constraint accessor.
- `src/classes/Application/API/Parameters/BaseAPIParameter.php`: `validateByCallback()` L279, `validateByEnum()` L297 (`new EnumValidation(array_values($values))`), `validate()` L428–L457 (prepends `RequiredValidation` for required params, stops at first error), `private array $validations` L475, `validateBy()` L477–L481. No getter for the validations.
- `Parameters/Type/StringParameter.php`: class docblock L30–L43 documents the `validateBy*` vs `set*` naming convention ("`set*` when they model a named parameter attribute"); `setMaxLength(int $maxLength)` L137–L140 → `validateBy(new MaxLengthValidation($maxLength))`; `resolveValue()` L142–L164 maps `''` and `null` to `$this->defaultValue`.
- `Parameters/Type/ClearableStringParameter.php` L36–L41: extends `StringParameter`, label `Clearable string`.
- `Parameters/Type/IntegerParameter.php` (L25–L123): label `t('Integer')`; no bounds API; `resolveValue()` returns `null` for absent/empty and non-numeric input.
- `Parameters/Type/StringListParameter.php` (L59–L160): `use ListParameterTrait`; label `t('String List')`; `getDefaultValue(): array` returns `$this->defaultValue ?? array()`.
- `Parameters/Type/Base64FileParameter.php`: `setMaxSize()` L62, `getMaxSize()` L75 — decoded bytes, own mechanism.
- `src/classes/Application/API/Parameters/README.md` "Key Concepts" (L22–L25) lists the validations but omits `MaxLengthValidation`.

### Established Patterns
- `set*` naming for attribute-modelling helpers — `Parameters/Type/StringParameter.php` L30–L43.

### Structural Observations
- `BaseAPIParameter::$validations`: private, no read access — the root cause of the gap.
- `BaseAPIParameter::validate()` mutates `$validations` via `array_unshift()` on every run for required parameters (pre-existing; `RequiredValidation` has no schema keyword, so a collector is unaffected).

### Constraints
- `tests/AppFrameworkTests/API/OpenAPI/ParameterConverterTest.php` (L46, L169, L251) builds parameters with `createMock(APIParameterInterface::class)` and friends: a new method on `APIParameterInterface` would break those mocks, so the capability must be an optional interface.

## Area: API bricks with hand-rolled checks

### Verified References
- `src/classes/Application/API/Traits/Search/SearchParamSupport.php`: `DEFAULT_MAX_SEARCH_LENGTH = 500` (L31), `VALIDATION_SEARCH_TOO_LONG = 9990801` (L36), `createParam()` (L56–L100) builds a `StringParameter` whose description names the limit and code, and checks `mb_strlen($value) > $maxLength` in a `validateByCallback()` closure. Used by `Traits/SearchAPITrait.php` L26–L32 and `Traits/LookupSearchAPITrait.php` L26–L32.
- `src/classes/Application/API/Traits/PaginatedAPITrait.php` `registerPaginationParams()` (L33–L92): `limit` and `offset` are `IntegerParameter`s with `validateByCallback()` closures (`1..$maxLimit` → `VALIDATION_INVALID_LIMIT`; `< 0` → `VALIDATION_INVALID_OFFSET`); neither parameter gets a default value. `getPaginationLimit()` (L104–L111) applies the default explicitly, its docblock explaining that a parameter default is only reached when validation fails.
- `src/classes/Application/API/Traits/PaginatedAPIInterface.php`: `VALIDATION_INVALID_LIMIT = 183701` (L65), `VALIDATION_INVALID_OFFSET = 183702` (L70).
- `src/classes/Application/API/Traits/SortableAPITrait.php` (L89–L146): `sortBy` and `sortDir` are `StringParameter`s with `validateByCallback()` closures that implement an enum check (`in_array(..., true)`, skipping `null` and `''`) with codes `SortableAPIInterface::VALIDATION_INVALID_SORT_BY = 9991301` / `VALIDATION_INVALID_SORT_DIR = 9991302` (`Traits/SortableAPIInterface.php` L44, L49). Since `StringParameter::resolveValue()` maps `''` to the (unset) default `null`, `EnumValidation`'s `null` skip covers the same inputs.
- `src/classes/Application/API/BaseMethods/BaseAPIMethod.php` L466–L468: any invalid parameter fails the request.
- Tests: `tests/AppFrameworkTests/API/Traits/PaginatedAPITraitTest.php`, `SearchAPITraitTest.php`, `LookupSearchAPITraitTest.php`, `SortableAPITraitTest.php` assert validation **codes** only, never message text.

### Structural Observations
- Three bricks (search, pagination, sort) duplicate existing or missing validators in closures only to get their own error code; all three constraints are invisible to the spec.

### Constraints
- The brick codes are documented inside the parameter descriptions and are public API.

## Area: Other framework consumers (benefit automatically)

### Verified References
- `src/classes/Application/Media/API/MediaMetadataAPITrait.php` L37, L59, L63: `setMaxLength()` on name, description, keywords.
- `src/classes/Application/Media/API/Methods/GetMediaDocumentsAPI.php` L160–L175: `orderBy`/`orderDir` string params with `validateByEnum()`.
- `src/classes/Application/Media/API/Methods/AddMediaDocumentAPI.php` L136: `validateByEnum()` on the media type.
- `src/classes/Application/Locales/API/AppLocaleParam.php` L25–L40: `StringParameter` implementing `SelectableValueParamInterface` **and** calling `validateByEnum()` — a live case for the enum intersection rule.
- `src/classes/Application/API/Parameters/Reserved/APIVersionParameter.php` L32: `validateByEnum()`, but reserved parameters are skipped by the converter.
- No `SelectableValueParamInterface` implementer is array-typed (no implementer uses `IDListParameter`, `StringListParameter` or `ListParameterTrait`).

## Area: Tests

### Verified References
- `tests/AppFrameworkTests/API/OpenAPI/`: `ParameterConverterTest.php`, `TypeMapperTest.php`, `MethodConverterTest.php`, `OpenAPIGeneratorTest.php`, …
- `tests/AppFrameworkTests/API/Parameters/`: `MaxLengthValidationTest.php`, `IntegerParameterTest.php`, `SelectableValueParamTest.php`, `StringListParameterTest.php`, `ClearableStringParameterTest.php`, … — no `EnumValidationTest.php`, `RangeValidationTest.php` or merger test exists.
- `tests/AppFrameworkTests/API/Traits/`: `PaginatedAPITraitTest.php`, `SearchAPITraitTest.php`, `LookupSearchAPITraitTest.php`, `SortableAPITraitTest.php`.
- Commands (`AGENTS.md` §6–§7): `composer test-file -- <path>`, `composer test-filter -- <pattern>`, `composer analyze`.

## Area: Documentation and maintenance rules

### Verified References
- `AGENTS.md` §2: new class file → `composer dump-autoload`; new coding convention → `docs/agents/project-manifest/constraints.md`; `.context/` is never committed from a feature branch.
- `changelog.md`: top section `v7.11.0 - WIP; UNRELEASED - API Search Bricks (Breaking-XS)`.
- `docs/agents/project-manifest/constraints.md`: section `## API Methods` (L248) with sub-sections up to `### API Parameter Descriptions` (L383).
- `docs/agents/whatsnew-editing.md` and `tests/application/WHATSNEW.xml` exist.

## Area: Origin (HCP Editor)

### Verified References
- `hcp-editor/docs/agents/plans/2026-12-18-content-discovery-apis-ms04-global-variables-rework-1/synthesis.md` L5, L34, L54, L73: WP-009 relaxed the OpenAPI `maxLength` criterion for the 2048-character global link URL cap because the framework generator never emits it; the synthesis recommends a framework plan for the generator.
- `hcp-editor/tools/diff-openapi.php` (allowlist default `tools/diff-openapi-allowlist.json`) and `hcp-editor/api/openapi.json` exist.

## Area: HCP Editor as testing ground

Added after the user brought the HCP Editor into scope (2026-12-18). Paths relative to the `hcp-editor` repository root.

### Verified References
- DEV mode is active: `composer.json.DEV` marker present, no `composer.json.PROD`; `vendor/mistralys/application_framework` is a symlink to `/Users/smordziol/Webserver/Workspaces/hcp-editor/FENRIR/application-framework/`. `composer.json` L133/L241 require `mistralys/application_framework` `7.9.1`. Scripts `switch-prod`/`switch-dev` (L92–L93). `AGENTS.md` L118: a plan touching a symlinked package stays in DEV for the whole plan; the return to PROD follows the plan.
- Branch at research time: `feature-link-methods` (ahead 71), with `api/openapi.json` already modified in the working tree.
- `api/openapi.json`: 93 paths (`/api/{Method}` → `post`), 735 query/header parameters, 14 JSON body properties. Generated by `composer generate-openapi-spec` (`composer.json` L75). `docs/agents/project-manifest/generated-artefacts.md` L64: examples embed live-database values; ship the spec only when the branch changes an API contract, regenerated on a clean database.
- `tools/diff-openapi.php` → `assets/classes/Maileditor/Composer/OpenAPIDiff/` (`OpenAPIDiff`, `OpenAPIDiffAllowlist`, `OpenAPIDiffReport`, `OpenAPIDiffException`). Pointers look like `/paths/api/{Method}/post/parameters/{index}/schema/{keyword}`. Examples are ignored. Exit code non-zero on any unallowed change to an existing method.
- `OpenAPIDiffAllowlist::findEntry()` (L252–L269) requires an exact `method` match; `matchesPattern()` (L271–L278) supports only a trailing `*` prefix match. A keyword-scoped rule across all methods ("any parameter's `maxLength`") is not expressible; the plan-specific allowlist would need one entry per method and could not restrict the keyword.
- Spec regeneration noise — the user reports that examples built from throwaway records change IDs, and that substructures appear and disappear between generations. Pre-run measurement (`hcp-spec-noise/noise-measurement.md`, 10 runs, 2026-12-18) found the following:
  - Against an unchanged dev database, the only structural noise is N01: `GetMailExportBatch` `jsonData` is keyed by mail IDs, because the rollback does not reset `AUTO_INCREMENT`. The committed allowlist already covers it.
  - There is no noise in parameters, request bodies or the global tree. `hcp-spec-noise/noise-allowlist.json` extends the committed allowlist with no entries of its own.
  - Substructure churn needs changing data. The dev database `maileditor_pigeon` is shared by all five workspaces, while test databases are per workspace. `SchemaInferrer` infers types from data (`null`, empty arrays, first list item), and `ResponseConverter` swallows example failures. All of this is limited to responses.
  - `ComposerScripts::generateOpenAPISpec()` exits 0 even when generation fails; only a `WARNING` line in its output shows it.
  - Fixing the noise is out of scope; the user has a separate plan for it.
- `tools/diff-openapi-allowlist.json`: one permanent entry (`GetMailExportBatch` live-ID keys). Plan-specific expected changes belong in an uncommitted allowlist that `extends` it (guide `docs/agents/guides/guide-adding-api-methods.md` L1550–L1590; `assets/classes/Maileditor/Composer/README.md` L202–L223).
- `tests/MailEditorTests/Composer/OpenAPIDiff/OpenAPIDiffTest.php` (24 tests, with `fixtures/`), suite `openapi-diff` in `phpunit-unit.xml` L118–L120.
- `/tests/output/` is gitignored (`.gitignore` L12) and already holds an earlier baseline folder (`tests/output/rework-3-baseline/`).
- Usage counts in `assets/classes`: `setMaxLength()` 5, `validateByEnum()` 10, `registerPaginationParams` 11 files, search bricks 11 files, sort brick 3 files. No custom `ParamValidationInterface` implementation and no direct `APIParameterInterface` implementation.
- `assets/classes/Maileditor/GlobalLinks/API/Methods/GetGlobalLinksAPI.php`: `MAX_URL_LENGTH = 2048` (L106); `url` `StringParameter` with `setMaxLength(self::MAX_URL_LENGTH)` (L180–L192). `tests/MailEditorTests/GlobalLinks/API/GetGlobalLinksAPITest.php` L158 asserts the description cap, L400 the over-length rejection. `assets/classes/Maileditor/GlobalLinks/README.md` L58: "the cap is stated in the parameter description".
- `assets/classes/Maileditor/Snippets/API/Methods/GetTextSnippetsAPI.php`: `VALIDATION_TEXT_CONTAINS_TOO_LONG = 9991202` (L106), `TEXT_CONTAINS_MAX_LENGTH = 500` (L108); `textContains` uses `validateByCallback($this->validateTextContains(...))` (L183), which re-implements a max-length check with `mb_strlen()` (L205–L223). `tests/MailEditorTests/Snippets/API/GetTextSnippetsAPITest.php` L476–L478 asserts the code **and** the message fragments `[501]` and `shorten it to at most 500 characters`.
- `assets/classes/Maileditor/Snippets/API/Params/TextSnippetCategoryIDParam.php`: `extends IntegerParameter`; `validatePositive()` (L52–L70) rejects values `< 1` with `ParamValidationInterface::VALIDATION_NON_NUMERIC_ID`; its non-numeric branch is unreachable because `IntegerParameter::resolveValue()` already turns non-numeric input into `null`. `GetTextSnippetsAPITest.php` L438–L451 asserts only an error response for `0` and `-3`.
- Other HCP callbacks (`ComtypeNameParam`, `TextSnippetIDParam`, `GlobalVariableIDParam`, `GlobalLinkIDParam`, `GetGlobalContentAPI`, `GlobalVariableSourceNameParamSet`) check existence or naming rules — no JSON Schema equivalent.
- `dev-changelog.md`: top section `v27.0.0 - WIP; UNRELEASED`.
- Test commands (`AGENTS.md` L155–L176): `composer test-suite-unit -- <suite>`, `composer test-group -- APIMethods`, `composer analyze`.

### Established Patterns
- Plan-specific, uncommitted allowlist extending the committed one — guide L1581–L1586.
- Before/after spec gate with a baseline stored under `tests/output/` — `tests/output/rework-3-baseline/`.

### Structural Observations
- `OpenAPIDiffAllowlist`: matching cannot express a keyword across methods or parameters (exact method, prefix-only path).
- `GetTextSnippetsAPI::validateTextContains()`: duplicates `MaxLengthValidation` only to report its own code.
- `TextSnippetCategoryIDParam::validatePositive()`: a minimum bound in a callback, with a dead branch.

### Constraints
- `.context/` and generated docs are not committed from a feature branch or in DEV mode (`AGENTS.md` L120).

## Area: Review integration (added 2026-12-18 with design-review.md and interface-review.md)

### Verified References
- `src/classes/Application/API/OpenAPI/OpenAPIGenerator.php`: class docblock (L37–L40) "Individual method conversion failures … are caught, logged via `error_log()`, and skipped. Generation never aborts." `processMethod()` (L233–L262) catches any `Throwable` from `MethodConverter::convertMethod()`, calls `error_log()` and records `$this->conversionErrors[$methodName]`; `toArray()` resets the array (L176); `getConversionErrors() : array<string,string>` (L206–L209). A method whose conversion throws is therefore missing from the spec without any console output.
- `src/classes/Application/API/OpenAPI/MethodConverter.php` (L56–L77): `convertMethod()` creates `new ParameterConverter($method)` per method (L68) and calls `convertParameters()`; one `MethodConverter` instance serves the whole run (`OpenAPIGenerator.php` L95).
- `src/classes/Application/API/APIManager.php` (L206–L222): `generateOpenAPISpec(string $outputPath = '') : string` constructs the `OpenAPIGenerator` locally, adds the `APP_URL` output replacement and returns only the written path; `getConversionErrors()` is unreachable for callers.
- `src/classes/Application/Composer/ComposerScripts.php` (L218–L237): `generateOpenAPISpec()` / `doGenerateOpenAPISpec()` call `APIManager::generateOpenAPISpec()` and echo `WARNING: OpenAPI spec generation failed` only for a thrown exception.
- Framework `composer.json` L154: `generate-openapi-spec` → `Application\Composer\ComposerScripts::generateOpenAPISpec`.
- HCP `assets/classes/Maileditor/Composer/ComposerScripts.php` (L103–L127): same shape; `WARNING:` line only when `APIManager::generateOpenAPISpec()` throws. `getConversionErrors()` is called nowhere in either repository.
- `src/classes/Application/API/OpenAPI/README.md` L893 and L921 document `getConversionErrors()`.
- `src/classes/Application/API/Parameters/BaseAPIParameter.php` (L297–L300): `validateByEnum(array $values) : self` is the only implementation (`APIParameterInterface.php` L103 declares it); no subclass overrides it. PHP allows the implementing class to add a trailing optional parameter without changing the interface.
- `src/classes/Application/API/Traits/SortableAPITrait.php`: `$sortByParam`/`$sortDirParam` are typed `?StringParameter` (L27–L28) and created with `new StringParameter(...)` (L89, L118), so the concrete `BaseAPIParameter::validateByEnum()` signature is reachable there.
- `vendor/mistralys/application-utils-core/src/ClassHelper/ClassHelper.php` (L380): `findClassesInFolder(FolderInfo $folder, bool $recursive=false, ?string $instanceOf=null) : FileHelper_PHPClassInfo_Class[]` — class discovery by folder and interface.
- `OpenAPIGenerator::generate()` (L153–L165) serialises `toArray()`, so conversion errors are available after `generate()` returns.
- `BaseAPIParameter::validate()` (L428–L456) runs the validations in registration order (after prepending `RequiredValidation` for required parameters) and stops at the first error, so when several stacked validations would fail, the first registered one reports its code.
- Framework tests exist for `tests/AppFrameworkTests/API/OpenAPI/OpenAPIGeneratorTest.php` and `MethodConverterTest.php`.
- Message wording of the migrated checks: search `'The [%s] parameter must not be longer than %d characters.'` (`SearchParamSupport.php` L90), limit `'… must be between 1 and %s.'` (`PaginatedAPITrait.php` L63), offset `'… must not be negative.'` (L81), sort `'… must be one of: %s.'` (`SortableAPITrait.php` L107, L137). A search of framework `src`, `tests`, `docs` and HCP `assets`, `tests`, `docs`, `js` (excluding plan folders and log files) finds these strings only at their definitions, plus `GetTextSnippetsAPITest.php` L476–L478 for the HCP `textContains` message. The other hits (`PaginatedExampleInvariant.php` L58, `RunStateTest.php` L154) are unrelated texts.
- HCP `validateByEnum()` calls are all on scalar parameters (`StringParameter`, `addParam()` string parameters, `VariableTypeIDParam`, `VariableSourceIDParam`); none on an array-typed parameter.

### Structural Observations
- `APIManager::generateOpenAPISpec()` hides the generator, so conversion errors (skipped methods) never reach the console of either `ComposerScripts`; a skipped method is only detectable by diffing the spec.
- `MethodConverter` and `ParameterConverter` have no channel for non-fatal diagnostics.

## Area: Audit integration (added 2026-12-18 with audit.md)

### Verified References
- `src/classes/Application/API/Parameters/BaseAPIParameter.php` (L477–L481): `validateBy(ParamValidationInterface $validation) : self` returns `$this`, typed as the base class. `StringParameter::setMaxLength()` (L137–L140) is declared `: self` with `@return $this` and returns `validateBy(...)` directly.
- `tests/AppFrameworkTests/API/OpenAPI/OpenAPIGeneratorTest.php`: a failing-method fixture already exists (`test_failingMethod_isSkipped_notFatal()` L361, `test_failingMethod_recordedInConversionErrors()` L378, `test_conversionErrors_clearedBetweenToArrayCalls()` L393), so a forced conversion error is available to a test without new fixtures.
- `StringListParameter` usages: framework `Parameters/ParamTypeSelector.php::stringList()` (L95–L97) creates one; `Countries/API/Params/AppCountryISOsParam.php` (L29) extends it; `Media/API/Methods/GetMediaDocumentsAPI.php` uses it. HCP `assets/classes`: `Comtypes/API/Methods/ResetValueVariationValuesAPI.php` (L97) and `GlobalVariables/API/Methods/GetGlobalVariablesAPI.php` (L135, L191) declare `StringListParameter` properties; `GlobalVariables/API/Methods/GetMailVariablesAPI.php` references it. Because parameters are also created through `ParamTypeSelector::stringList()` and subclasses, a source search alone is not a complete list; the baseline spec is the complete source: `StringListParameter::getDefaultValue()` always returns an array, so every `String List` parameter appears in the baseline as `type: string` with an array `default`.

## Strategic Context

- Repository vision (mid-term): improve test coverage, stricter typing, PHPStan level increase — the plan adds typed seams and unit tests.
- Insight `13988f23-b8f5-4427-a971-4464d1e06620` (diff generated API schemas structurally): relevant for the HCP Editor follow-up — the spec diff will report the new keywords on many methods. No stored insight describes the structures this plan reshapes, so none needs reconciliation.
- Insight `9c2b0bde-7de0-4093-8996-226d94d2fbc8` (check a generated artifact by sampling a feature that must be present): the spec gate samples known-present keywords (e.g. `maxLength: 2048` on `GetGlobalLinks.url`) instead of only checking that nothing unexpected changed.
