---
id: lint-config
title: Lint and static analysis configuration
scope: .php-cs-fixer.config.php, .php-stan.config.neon, run, scripts/Application.php, scripts/Commands/, scripts/helpers.php, packages/*/composer.json
triggers:
  - changing the shared php-cs-fixer configuration
  - changing the shared PHPStan configuration
  - modifying dev CLI commands or shared helpers
  - adding or changing `run` command aliases
  - understanding how lint runs per-package vs root
  - adding or changing package lint scripts
---

# lint-config

Read the [linting guide](../docs/linting.md) before changing the lint setup or dev commands. It documents php-cs-fixer rules, the PHPStan level, `run` dev CLI commands, per-package scripts, and hooks.

## Repository constraints

- **Do not duplicate lint config in packages.** Shared logic lives in root config files and `scripts/`; packages only invoke them by passing their own name as an argument.
- **Do not add per-package php-cs-fixer or PHPStan config files** unless a package genuinely cannot share the root config (document the reason if you must diverge).
- Lint and CI config changes are **dev-only** and do not require a CHANGELOG entry.
- All paths are relative to the repo root.

## Checklist

- [ ] Package has `lint`, `lint:ci`, `lint:format`, `lint:check` scripts in `composer.json`
- [ ] Scripts delegate to `../../run lint:format <pkg>` and `../../run lint:check <pkg>`
- [ ] No per-package `.php-cs-fixer.php` or `phpstan.neon` added
- [ ] `composer run lint:ci` passes from the package directory

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).

## Reference

| Concern | Path |
|---------|------|
| Contributor guide | [`docs/linting.md`](../docs/linting.md) |
| CLI entry | `run` → `scripts/Application.php` |
| Shared CS fixer config | `.php-cs-fixer.config.php` |
| Shared PHPStan config | `.php-stan.config.neon` |
| CLI smoke tests | `scripts/run.test.php` |
| Git hook config | `.captainhook.config.json` |
| Canonical package scripts | `packages/cnpj-fmt/composer.json` (`scripts`) |
