# CI and release

The `br-utils-php` monorepo runs lint and tests in GitHub Actions and releases packages through manual `workflow_dispatch`.

## CI workflow (`.github/workflows/ci.yml`)

Triggered on every push to any branch and on `workflow_dispatch`.

### Discovery step

The CI first **dynamically discovers** which packages have `lint:ci` and `test` scripts by scanning each `packages/*/composer.json`. Packages without these scripts are skipped automatically. This means:

- Adding a new package is picked up by CI as soon as its `composer.json` has `lint:ci` and `test` scripts.
- Removing a script drops the package from the corresponding matrix.

### Matrix jobs

After discovery, two reusable workflows run in parallel:

| Job | Workflow | Matrix |
|-----|----------|--------|
| Lint | `.github/workflows/.lint.yml` | `packages × PHP [8.2, 8.3, 8.4, 8.5]` |
| Test | `.github/workflows/.test.yml` | `packages × PHP [8.2, 8.3, 8.4, 8.5]` |

### Lint job (`.lint.yml`)

Per matrix cell:
1. Checkout + setup PHP + install root `vendor/` + install package `vendor/`
2. `composer validate --strict` (root and package)
3. `composer run lint:ci` in the package directory

### Test job (`.test.yml`)

Per matrix cell:
1. Checkout + setup PHP + install package `vendor/`
2. `composer validate --strict`
3. `composer test` in the package directory (passes `API_URL` and `API_TOKEN` env vars)

Before installing package dependencies, both reusable workflows can register local monorepo packages as temporary path repositories (versions taken from each package's `CHANGELOG.md`). The CI workflow enables this through `use-local-packages: true` so unpublished internal packages such as `lacus/br-utils-commons` resolve without changing committed `composer.json` manifests. Release gates keep `use-local-packages: false` so a premature release fails before its tag is pushed.

## Release workflow (`.github/workflows/release.yml`)

Triggered by **manual `workflow_dispatch`** only. Inputs: `package` (required, the package folder name), `version` (optional; defaults to latest section in `CHANGELOG.md`).

Steps:
1. Run lint + test for the package (same reusable workflows as CI)
2. Extract release notes from `packages/<pkg>/CHANGELOG.md` via `php run release` (`scripts/Commands/ReleaseCommand.php`)
3. Validate that a `{pkg}/main` branch exists
4. Create a GitHub Release with tag `lacus/<composer-name>@X.Y.Z`
5. Push the version tag to the standalone subtree repo `LacusSolutions/br-utils-php_{composer-name}`

`<composer-name>` is the part of the package's `composer.json` `"name"` after the `lacus/` vendor prefix (for example `br-utils-commons` for `packages/commons`). For most packages it equals the folder name.

Releases are maintainer-only. If you need a release, ask the maintainer.

## Subtree sync (`.github/workflows/subtrees-sync.yml`)

On push to `main`, each package is synced to:
- In-monorepo branch: `{pkg}/main`
- Standalone repo: `git@github.com:LacusSolutions/br-utils-php_{composer-name}.git`

`<composer-name>` is derived from the package's `composer.json` `"name"` (without the `lacus/` prefix), so `packages/commons` syncs to `br-utils-php_br-utils-commons`.

## Local validation commands

Run these from the repo root before declaring any implementation task complete:

```bash
# Single package — full CI equivalent
cd packages/<pkg>
composer install --no-interaction
composer run lint:ci
composer run test

# From the root — all packages
php run lint:ci
composer run test:all
```

If any command fails, fix the issue before marking the task done.

## When to edit workflow files

Edit `.github/workflows/ci.yml`, `.lint.yml`, `.test.yml`, or `release.yml` only when:
- Adding a new job or check required by a tooling decision.
- Bumping a pinned action version after maintainer approval.
- Fixing a broken workflow step.

Workflow file changes are dev-only and do **not** require a CHANGELOG entry.

## Reference

| Concern | Path |
|---------|------|
| CI entry | `.github/workflows/ci.yml` |
| Reusable lint workflow | `.github/workflows/.lint.yml` |
| Reusable test workflow | `.github/workflows/.test.yml` |
| Release workflow | `.github/workflows/release.yml` |
| Subtree sync | `.github/workflows/subtrees-sync.yml` |
| CLI router | `run` (`php run lint:ci`, `php run release`, etc.) |
| Release command | `php run release` (`scripts/Commands/ReleaseCommand.php`) |
| Changelog guide | [`changelogs.md`](changelogs.md) |
