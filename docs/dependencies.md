# Dependency policy

Dependencies in `br-utils-php` follow a strict policy: approval before adding new ones, a fixed package direction, Packagist semver constraints, and per-package `vendor/` installs (with gitignored lockfiles). The `run deps` CLI prints the internal graph.

## Hard rules

- **Ask the maintainer** before adding any new runtime or dev dependency to any package or the root. Do not assume approval is implied by any task description.
- Follow the strict **dependency direction**: upstream packages must not depend on downstream ones:

```
commons → {cpf,cnpj}-dv → {cpf,cnpj}-{fmt,gen,val} → {cpf,cnpj}-utils → br-utils
```

Reverse edges (e.g. `commons` importing from `cnpj-fmt`) are forbidden.

- Do not add per-package build, lint, or analysis tooling to `"require-dev"` of multiple packages individually. Shared dev tooling lives in the root `composer.json`.
- Each package has its own `composer.json` and `vendor/`, and there is no hoisted workspace install. Internal dependencies must reference published Packagist versions, not path repositories. CI registers local monorepo packages as temporary path repositories for validation; never commit that setup to package manifests.
- `packages/*/composer.lock` and `vendor/` are gitignored; do not commit package lockfiles. The root `composer.lock` is tracked and must stay in sync with root `composer.json`.

### When maintainer approval is NOT needed

Bumping an **already-declared internal dependency** to a new published semver range that mirrors what a sibling package uses (e.g. bumping an internal `-dv` constraint across all consumers) is safe to replicate without explicit approval. Verify the existing declaration before updating.

## Before changing dependencies

1. Check `packages/<pkg>/composer.json` `"require"` and `"require-dev"` fields.
2. Check the root `composer.json` `"require-dev"` to confirm shared tooling is not already available at root.
3. Identify downstream packages that will be affected by a new internal dep version bump; use `php run deps` (see [Inspecting internal dependencies](#inspecting-internal-dependencies)).
4. Confirm the proposed edge respects [dependency direction](#dependency-direction-reference); a reverse edge will show up as an unexpected branch in the forward tree.
5. If approval is needed, stop and ask; do not speculatively add the dependency.

## Inspecting internal dependencies

`php run deps` runs the `DepsCommand` Symfony Console command (`scripts/Commands/DepsCommand.php`), which scans every `packages/*/composer.json`, builds the `lacus/*` dependency graph from declared constraints, and prints box-drawing trees to the console. Use it before adding or bumping internal deps to verify direction and blast radius.

```bash
# All packages — forward trees from roots (default)
php run deps

# All packages — who depends on whom
php run deps -r

# One package — its internal dependencies
php run deps cnpj-utils

# One package — packages that depend on it (e.g. before bumping commons)
php run deps -r commons

# Include require-dev edges (marked [dev])
php run deps --dev
```

Package names accept the folder name (`cnpj-utils`) or Composer name (`lacus/cnpj-utils`). Only `"require"` edges are shown unless `--dev` is passed.

## Internal dependencies (Packagist versioning)

PHP packages depend on each other via published Packagist semver constraints, not path repositories or workspace symlinks.

### Version constraint convention

Use **tilde notation** (`~X.Y.Z`) for BR Utils monorepo packages (`lacus/cpf-*`, `lacus/cnpj-*`, `lacus/br-utils`):

```json
{
  "require": {
    "php": "^8.2",
    "lacus/cnpj-dv": "~2.0.0",
    "lacus/br-utils-commons": "^1.0"
  }
}
```

Tilde notation allows only patch-level updates within the pinned minor line (`~1.1.0` accepts `>=1.1.0 <1.2.0`). This prevents unexpected minor-version feature additions from propagating between BR Utils packages without explicit constraint bumps and changelog visibility.

**Exception for `lacus/br-utils-commons`:** Use **caret notation** (`^X.Y`). `lacus/br-utils-commons` is the shared foundation package with its own release roadmap. BR Utils packages should accept minor-version updates from `lacus/br-utils-commons` (bug fixes and new features alike) while still excluding major versions (`^1.0` accepts `>=1.0.0 <2.0.0`).

When bumping a **tilde-constrained** internal dependency, specify the **full `X.Y.Z` version** based on the currently published release. Look up the latest tag with:

```bash
cd php && git tag -l "$(jq -r '.name' packages/<pkg>/composer.json)@*" | sort -V | tail -n 1
```

Tags use the package's Composer name (`lacus/<pkg>` for most packages, `lacus/br-utils-commons` for `commons`). Strip the `<composer-name>@` prefix to get the bare SemVer (e.g. `1.1.0`), then write `~1.1.0`. For `lacus/br-utils-commons`, bump the caret minor line instead (e.g. `^1.0` → `^1.1`) when a new minor release should be adopted.

After editing a package `composer.json` dependency field, resolve it locally to verify the constraint:

```bash
composer update --working-dir=packages/<pkg>
```

This also regenerates `packages/<pkg>/composer.lock`, which is gitignored. Commit only the package `composer.json` change. When internal packages are not yet published, register local monorepo packages as temporary path repositories for local verification, as CI does; do not commit those repositories.

For root `composer.json` dependency changes, resolve with `composer update` from the repo root and commit the updated root `composer.lock` alongside `composer.json`; the root lockfile is tracked and CI/release workflows install from it.

## Dependency direction reference

| Package | Allowed upstream deps |
|---------|----------------------|
| `commons` (`lacus/br-utils-commons`) | (none, foundation) |
| `{cpf,cnpj}-dv` | `lacus/br-utils-commons` |
| `{cpf,cnpj}-{fmt,gen,val}` | `lacus/br-utils-commons`, same-domain `-dv` |
| `{cpf,cnpj}-utils` | all same-domain leaf packages |
| `br-utils` | `lacus/cpf-utils`, `lacus/cnpj-utils` (and by extension all leaves) |

## Root `"require-dev"` (shared dev tooling)

The root `composer.json` holds dev tooling used across all packages:

- `friendsofphp/php-cs-fixer`: code style
- `phpstan/phpstan`: static analysis
- `captainhook/captainhook`: git hooks
- `ramsey/conventional-commits`: commit message validation
- `symfony/process`, `symfony/filesystem`, `symfony/console`: used by lint scripts

Package-level `"require-dev"` holds only the test tooling for that package: `pestphp/pest` (plus `mockery/mockery` in the generator packages), or `phpunit/phpunit` with `spatie/phpunit-watcher` for the `commons` foundation.

## Changelog

Adding or bumping a runtime `"require"` constraint in `packages/<pkg>/composer.json` is user-facing and requires a CHANGELOG entry (see the [changelog guide](changelogs.md)). Changing `"require-dev"` or `"scripts"` only does not require a CHANGELOG entry.

## Reference

| Concern | File |
|---------|------|
| Internal dependency graph (CLI) | `php run deps` (`scripts/Commands/DepsCommand.php`) |
| Root dev tooling | `composer.json` `"require-dev"` |
| Package runtime deps | `packages/<pkg>/composer.json` `"require"` |
| Package lockfile | `packages/<pkg>/composer.lock` (gitignored; do not commit) |
| Canonical package config | `packages/cnpj-fmt/composer.json` |
