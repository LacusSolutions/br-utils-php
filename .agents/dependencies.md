---
id: dependencies
title: Dependency policy
scope: packages/*/composer.json, composer.json
triggers:
  - adding a new Composer dependency
  - adding a devDependency or changing require-dev
  - changing runtime require constraints
  - deciding whether a dependency is allowed
  - exploring the internal dependency graph
  - identifying downstream packages affected by a dep change
---

# dependencies

Use the [dependency policy guide](../docs/dependencies.md) for version constraint conventions, `php run deps` usage, the dependency direction table, and root dev tooling. The rules below cover what agents must do before changing a dependency.

## Repository constraints

- **Always ask the developer** before adding any new runtime or dev dependency to any package or the root. Do not assume approval is implied by any task description.
- Follow the strict dependency direction: `commons → {cpf,cnpj}-dv → {cpf,cnpj}-{fmt,gen,val} → {cpf,cnpj}-utils → br-utils`. Reverse edges are forbidden.
- Do not add per-package build, lint, or analysis tooling to `"require-dev"` of multiple packages individually; shared dev tooling lives in the root `composer.json`.
- Each package has its own `composer.json` and `vendor/`; internal dependencies must reference published Packagist versions, not path repositories. CI registers local monorepo packages as temporary path repositories for validation; keep that setup in the workflow, never in committed package manifests.
- Package lockfiles (`packages/*/composer.lock`) and `vendor/` directories are gitignored; never commit them. The root `composer.lock` is tracked and must be updated with root `composer.json` dependency changes.

### When developer approval is NOT needed

Bumping an **already-declared internal dependency** to a new published semver range that mirrors what a sibling package uses is safe to replicate without explicit approval. Verify the existing declaration before updating.

## Before changing dependencies

1. Check `packages/<pkg>/composer.json` `"require"` and `"require-dev"` fields.
2. Check the root `composer.json` `"require-dev"` to confirm shared tooling is not already available at root.
3. Identify downstream packages affected by an internal dep bump; use `php run deps` (see [Inspecting internal dependencies](../docs/dependencies.md#inspecting-internal-dependencies)).
4. Confirm the proposed edge respects dependency direction; a reverse edge will show up as an unexpected branch in the forward tree.
5. If approval is needed, stop and ask; do not speculatively add the dependency.

After editing a package `composer.json` dependency field, resolve it locally to verify the constraint with `composer update --working-dir=packages/<pkg>` (or `composer install` when the lockfile already matches). Commit only the package `composer.json` change; `packages/<pkg>/composer.lock` is gitignored.

For root `composer.json` dependency changes, resolve with `composer update` from the repo root and commit the updated root `composer.lock` alongside `composer.json`; the root lockfile is tracked and CI/release workflows install from it.

## Changelog

Adding or bumping a runtime `"require"` constraint is user-facing and requires a CHANGELOG entry (see [changelogs harness](changelogs.md)). Changing `"require-dev"` or `"scripts"` only does not require a CHANGELOG entry.

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).

## Reference

| Concern | Path |
|---------|------|
| Contributor guide | [`docs/dependencies.md`](../docs/dependencies.md) |
| Internal dependency graph (CLI) | `php run deps` (`scripts/Commands/DepsCommand.php`) |
| Root dev tooling | `composer.json` `"require-dev"` |
| Package runtime deps | `packages/<pkg>/composer.json` `"require"` |
| Package lockfile | `packages/<pkg>/composer.lock` (gitignored; do not commit) |
| Canonical package config | `packages/cnpj-fmt/composer.json` |
