# Agent harnesses

This directory is the **source of truth** for specialized AI agent instructions in the `br-utils-php` repository. Harnesses are tool-agnostic; any agent (Cursor, Codex, Claude Code, Copilot, Aider, etc.) can load them by path.

[`AGENTS.md`](../AGENTS.md) covers baseline repository rules. This directory owns task-specific instructions; when a harness applies, its file overrides any brief summary in `AGENTS.md`.

Human-facing contributor documentation (architecture, linting, dependencies, CI/release, changelog guide) lives under [`docs/`](../docs/); harnesses link there instead of duplicating it.

## Instruction precedence

When instructions conflict, **the more specific scope wins**:

| Priority    | Location                            | Applies when                                              |
| ----------- | ----------------------------------- | --------------------------------------------------------- |
| 1 (highest) | `packages/<pkg>/.agents/`           | Working in that package and a package harness exists      |
| 2           | `packages/<pkg>/AGENTS.md`          | Working in that package and the file exists               |
| 3           | Repository root `.agents/` (this directory) | A root harness matches the task                  |
| 4 (lowest)  | Repository [`AGENTS.md`](../AGENTS.md) | Always (baseline rules)                                |

Load and apply every layer relevant to the task. Package-level `.agents/` or `AGENTS.md` entries **override** root harnesses and root `AGENTS.md` on the same topic for that package.

## How to use

1. Read [`AGENTS.md`](../AGENTS.md) for baseline rules (runtime, commands, structure, commit standards).
2. If working inside `packages/<pkg>/`, check for `packages/<pkg>/AGENTS.md` and `packages/<pkg>/.agents/` and prefer them over root instructions when they differ.
3. When a root harness trigger matches the table below, read and follow that harness file **in full** before making changes, unless step 2 provides a more specific override.
4. Paths in harness files are relative to the repository root unless they are Markdown links (which resolve relative to the file).

## Available harnesses

| ID | File | Use when |
|----|------|----------|
| `readme-docs` | [`readme-docs.md`](readme-docs.md) | Creating, rewriting, reviewing, or translating `packages/*/README.md` or `README.pt.md` |
| `unit-tests` | [`unit-tests.md`](unit-tests.md) | Writing, updating, reviewing, or running unit tests under `packages/*/tests/` |
| `changelogs` | [`changelogs.md`](changelogs.md) | Creating or editing `packages/*/CHANGELOG.md`; deciding SemVer bump level; reviewing changelog entries |
| `package-arch` | [`package-arch.md`](package-arch.md) | Implementing or changing package source code; designing `src/` layout; exception classes; snake_case helpers |
| `public-api` | [`public-api.md`](public-api.md) | Any change to exported classes, method signatures, options, defaults, or namespace visible to Packagist consumers |
| `new-package` | [`new-package.md`](new-package.md) | Scaffolding a new workspace package from scratch |
| `lint-config` | [`lint-config.md`](lint-config.md) | Changing `.php-cs-fixer.config.php`, `.php-stan.config.neon`, `run`, `scripts/Application.php`, `scripts/Commands/`, or `scripts/helpers.php` |
| `phpdoc` | [`phpdoc.md`](phpdoc.md) | Adding or reviewing PHPDoc on classes, methods, exceptions, constants, or function files |
| `domain-parity` | [`domain-parity.md`](domain-parity.md) | Porting a CPF feature to CNPJ (or vice versa); checking intentional divergences |
| `aggregator-package` | [`aggregator-package.md`](aggregator-package.md) | Implementing or changing `cpf-utils`, `cnpj-utils`, or `br-utils` |
| `ci-release` | [`ci-release.md`](ci-release.md) | Editing `.github/workflows/` files; understanding the CI pipeline; local validation before declaring done |
| `dependencies` | [`dependencies.md`](dependencies.md) | Adding any new Composer dependency; changing runtime `require` constraints; updating `composer.lock`; inspecting the internal graph via `php run deps` |

## Adding a harness

### Root harness (this directory)

1. Add `<name>.md` here with YAML frontmatter (`id`, `title`, `scope`, `triggers`).
2. Register it in the table above (this file is the root harness catalog; do not duplicate the table elsewhere).
3. Add a one-line pointer under **Agent harnesses** in [`AGENTS.md`](../AGENTS.md) linking back here.
4. If the harness contains contributor-facing explanation, put that in a page under `docs/` and link to it.

### Package-level harness

1. Add `packages/<pkg>/.agents/` and/or `packages/<pkg>/AGENTS.md` for rules that apply only to that package.
2. Register package harnesses in `packages/<pkg>/.agents/README.md` when using a `.agents/` directory.
3. Do not duplicate root harness content unless the package genuinely diverges; state overrides explicitly.
