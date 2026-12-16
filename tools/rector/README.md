# Rector migrations

Rector configs shipped with the framework to migrate code mechanically
when classes are renamed or namespaced.

## Convention

One class map plus one Rector config per migration, named per framework
version and topic:

- `{topic}-v{VERSION}-class-map.php` returns an `array<string,string>`
  (legacy class name => new fully qualified class name).
- `{topic}-v{VERSION}-rename.php` is a Rector config applying
  `RenameClassRector` with that map. It sets no paths.

## Available migrations

| Version | Files | Purpose |
|---|---|---|
| 7.9 | `connectors-v7.9-class-map.php`, `connectors-v7.9-rename.php` | Renames the legacy `Connectors_*` classes to the namespaced `Connectors\*` classes. |

## Usage

From the consuming project (requires `rector/rector`):

```
vendor/bin/rector process <paths> --config vendor/mistralys/application_framework/tools/rector/connectors-v7.9-rename.php
```

Add `--dry-run` first to preview the changes.

## Limitations

Rector only rewrites class references it can resolve in the code. After
running the 7.9 migration, check the following by hand:

- **Bare `use Connectors;` imports are not rewritten.** The short name
  stays `Connectors`, so Rector sees no change. Replace the import with
  `use Connectors\Connectors;`.
- **Imports are not normalized.** The config does not enable
  `importNames`, so references are rewritten to fully qualified names
  inline, and `use` lines for legacy names inside files that are already
  namespaced may be left behind. Run a cleanup pass afterwards: replace
  inline FQNs with `use` imports and remove redundant or stale imports.
- **String-literal class references are not rewritten.** A legacy name
  inside a quoted string (for example `'Connectors_Request'`) is left
  as-is. Search for the legacy names afterwards and update such
  references manually.
