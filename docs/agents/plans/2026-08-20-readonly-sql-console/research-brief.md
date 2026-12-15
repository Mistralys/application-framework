# Research Brief

## Scope Sketch

- Developer area & screen registration — `src/classes/Application/Development/Admin/` — integration (new screen)
- New SQL console screen — `src/classes/Application/Development/Admin/Screens/` — new code
- Read-only DB connection — `src/classes/DBHelper/DBHelper.php` + boot + config registry — modification/new
- Query safety layer — new utility class under `src/classes/DBHelper/` or `Development/` — new code
- Rights — `src/classes/Application/Development/Admin/DevScreenRights.php` — modification
- Tests — `tests/` — new
- Documentation — `changelog.md`, project manifest — modification

## Area: Developer Area & Screen Registration

### Verified References
- `src/classes/Application/Development/Admin/Screens/DevelArea.php` (L74-98): auto-registers every subscreen implementing `DevelModeInterface`; navigation built from `getNavigationTitle()` + `getDevCategory()`. No manual wiring needed for a new screen.
- `src/classes/Application/Development/Admin/Screens/DatabaseDumpDevMode.php` (L33-84): reference template — `extends BaseMode implements DevelModeInterface`, `use DevelModeTrait`, defines `URL_NAME`, `getRequiredRight()`, `getTitle()`, `getNavigationTitle()`, `getDevCategory()`, `_handleActions()`, renders a `UI_DataGrid`.
- `src/classes/Application/Admin/Traits/DevelModeTrait.php` (L9-27): supplies `getParentScreenClass()` → `DevelArea::class` and default submode plumbing.
- `src/classes/Application/Admin/Traits/DevelModeInterface.php` (L12): requires `getDevCategory() : string`.

### Patterns & Conventions
- Form-based dev/admin screens use the Formable API: `createFormableForm($name)`, `addFormablePageVars()`, `isFormValid()` — see `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` (L90, L222-226).
- Results render via `UI_DataGrid` (see `DatabaseDumpDevMode`).

### Constraints
- `DevelArea::initItems()` instantiates subscreens in non-admin mode; the new screen must be safe to instantiate for navigation (no side effects in constructor).

## Area: Rights / Access Control

### Verified References
- `src/classes/Application/Development/Admin/DevScreenRights.php`: all dev screens gate on `Application_User::RIGHT_DEVELOPER` (e.g. `SCREEN_DATABASE_DUMPS`). Add a new `SCREEN_SQL_CONSOLE = Application_User::RIGHT_DEVELOPER` constant.

### Constraints
- Access is developer-only by construction; no new permission model required.

## Area: Database Layer & Read-Only Enforcement

### Verified References
- `src/classes/DBHelper/DBHelper.php`:
  - `registerDB(string $id, string $name, string $username, string $password, string $host, int $port=0)` (L967-979) — supports **multiple named connections**.
  - `selectDB(string $id)` (L982-985) and internal `self::$selectedDB` / `self::$db[...]` (L1129-1174) — connections are cached per id; switching is supported.
  - `getDB() : PDO` (L1127-1175) — builds one PDO per registered id with `ERRMODE_EXCEPTION`, non-persistent, `SET NAMES latin1`.
  - `init()` (register lines ~L967 caller) registers only the `'main'` connection from `APP_DB_NAME/USER/PASSWORD/HOST/PORT`.
  - Query API: `fetchAll()` (L591), `fetch()` (L529), `fetchKey()`, `fetchCount()`, plus write methods `insert/update/delete/execute`. `fetchAll()` returns `PDO::FETCH_ASSOC` rows.
- `src/classes/Application/Bootstrap/Screen.php` (L248-278): `initDatabase()` calls `DBHelper::init()`; in devel env it sets `sql_mode` to `APP_DEVEL_SQL_MODE`. This is the boot hook where a second (read-only) connection would be registered.
- `src/classes/Application/ConfigSettings/BaseConfigRegistry.php` (L199-221): declares `DB_NAME/HOST/USER/PASSWORD/PORT` config constant names — the place to add read-only counterparts (e.g. `DB_READONLY_USER`, `DB_READONLY_PASSWORD`).

### Patterns & Conventions
- Multiple DB connections are a first-class feature (`registerDB` keyed by id, `selectDB`). A `'readonly'` connection fits the existing model with zero new mechanism.
- MySQL/PDO with mysqlnd can execute stacked (`;`-separated) statements — must be blocked at the app layer regardless of the DB user.

### Constraints
- The `'main'` account has full write privileges; app-layer parsing alone on that connection is not a hard guarantee. A dedicated read-only MySQL grant is the only engine-enforced boundary.
- `getDB()`/`selectDB()` mutate shared static state; the console must save and restore the previously selected DB after running a query, or use a dedicated fetch that targets the readonly id without disturbing `main`.

## Area: Query Safety Layer

### Verified References
- No existing SQL-sanitising/whitelisting utility found in `src/classes/DBHelper/` (verified by search) — this is new code.
- `DBHelper_OperationTypes` distinguishes operation types (e.g. `TYPE_SELECT`, `TYPE_SET`) — usable to assert SELECT-only intent.

### Constraints
- Must strip comments, reject anything but a single `SELECT`/`SHOW`/`EXPLAIN`/`DESCRIBE`, block multiple statements, and enforce a `LIMIT` + execution timeout.

## Area: Testing

### Verified References
- Framework tests live under `tests/` (PHPUnit >= 13.0). `composer test-file -- <path>`, `composer test-filter -- <pattern>` (AGENTS.md §6).

### Constraints
- `array()` only; PHP 8.4; classmap autoloading (`composer dump-autoload` after new files); use Composer scripts for PHPStan (`composer analyze`).

## Area: Documentation

### Verified References
- `changelog.md` format: `## vX.Y.Z - Title` then bullet lines. Current version `7.4.0` (`VERSION` file).
- AGENTS.md §2 maintenance rules: new class file → `composer dump-autoload`; directory/module changes → `composer build` to refresh `.context/`.

## Strategic Context
- This is a framework-level developer tool; it belongs in the Application Framework (where the Developer area lives), not in HCP Editor, so all consumer apps benefit. Aligns with the developer-tooling precedent (`DatabaseDumpDevMode`, `AppSettingsDevelMode`, `MessageLogDevelMode`).
- Motivating use case: running ad-hoc diagnostic queries (e.g. the country-desync detection query from `hcp-editor/docs/agents/bug-reports/missing-country.md`) without live DB access. This console could substitute for the standalone `country-desync-check` report CLI proposed in the companion plan.
