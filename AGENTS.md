# AGENTS.md

This file is the **primary entry point** for AI agents working in the PHP subrepo. Read this file first. It provides baseline rules for every task and links to the specialized harnesses in [`.agents/`](.agents/) for task-specific instructions.

**Reference standard:** All packages use the **v2** conventions: `Lacus\BrUtils\{Cpf|Cnpj|Commons}\` namespaces (with `Lacus\BrUtils` as the top-level façade class), typed exception hierarchies, and Pest 3 tests (except the `commons` foundation package, which keeps its PHPUnit 10 suite). `cnpj-*` and `cpf-*` are parallel references; match the sibling package and the conventions below for new or updated code.

## Instruction precedence

When instructions conflict, **the more specific scope wins**:

1. **`packages/<pkg>/.agents/`**: package-level harness (if present)
2. **`packages/<pkg>/AGENTS.md`**: package-level agent rules (if present)
3. **Repository root**: [`.agents/`](.agents/) harnesses, then this file

Apply every layer relevant to your task. Where a package-level `AGENTS.md` or `.agents/` entry contradicts or overrides root-level guidance, follow the package-level instruction.

---

## Root-level guidelines

### Runtime and package manager

The project uses **PHP** (`^8.2`) and **Composer**. Each package has its own `composer.json` and `vendor/` directory, and there is no hoisted monorepo install. Install dependencies per package:

```bash
composer install --working-dir=packages/<pkg>
```

Do not assume a root-level install covers package dependencies. Prefer Composer over any other PHP package manager.

### Dependencies

See the [dependency policy](docs/dependencies.md) for the full policy (approval, Packagist versioning, internal dep direction, lockfile update) and the [dependencies harness](.agents/dependencies.md) for agent-specific rules.

### Project structure

The repository is a monorepo with 12 independent packages under `packages/*`. Source is shipped directly via PSR-4 autoload, with no build step and no `dist/` directory.

```
packages/
  commons/         # Shared helpers (foundation, lacus/br-utils-commons)
  cpf-dv/          # CPF check digits
  cpf-fmt/         # CPF formatter
  cpf-gen/         # CPF generator
  cpf-val/         # CPF validator
  cpf-utils/       # CPF aggregator
  cnpj-dv/         # CNPJ check digits
  cnpj-fmt/        # CNPJ formatter
  cnpj-gen/        # CNPJ generator
  cnpj-val/        # CNPJ validator
  cnpj-utils/      # CNPJ aggregator
  br-utils/        # Top-level CPF + CNPJ aggregator
```

### Configurations

Shared tooling lives at the PHP subrepo root:

- `composer.json`: root dev tools, orchestration scripts
- `.php-cs-fixer.config.php`: shared PSR-12 formatting rules
- `.php-stan.config.neon`: shared PHPStan level-10 config
- `.captainhook.config.json`: git hooks (pre-commit, commit-msg, pre-push)
- `run`: Symfony Console CLI for monorepo dev commands (`php run <command> [args...]`)
- `scripts/Application.php`, `scripts/Commands/`, `scripts/helpers.php`: dev CLI and shared orchestration

Prefer changing these only when necessary and in line with existing patterns. Do not add per-package php-cs-fixer or PHPStan config files.

### Package strategy

Packages are split by domain (`commons`, `cpf-*`, `cnpj-*`, `br-utils`). Follow the existing dependency direction:

```
commons → {cpf,cnpj}-dv → {cpf,cnpj}-{fmt,gen,val} → {cpf,cnpj}-utils → br-utils
```

Upstream packages must not import downstream ones.

### Lint and format

Linting and formatting use **php-cs-fixer** (style) and **PHPStan** (static analysis, level 10). Run from the subrepo root:

```bash
php run lint:ci               # dry-run check (CI equivalent)
php run lint                  # format + check
composer run lint:ci        # same via Composer
composer run lint           # same via Composer
```

From inside a package directory (`packages/<pkg>/`):

```bash
composer run lint:ci
composer run lint
```

See the [linting guide](docs/linting.md) for the full setup, shared script invocation, and per-package script conventions, and the [lint-config harness](.agents/lint-config.md) for agent constraints.

### Commit and standards

**CaptainHook** (git hooks) and `ramsey/conventional-commits` enforce conventional commits on every commit. Commit messages must follow the conventional format. Use the package folder name as the scope when changes are isolated to one package: `<type>(<pkg-name>): <message>` (e.g. `fix(cnpj-val): correct check digit`). Exception: the foundation package in `packages/commons` uses the scope `br-utils-commons` (`<type>(br-utils-commons): <message>`).

### CI

See the [CI and release guide](docs/ci-release.md) for the full pipeline (matrix PHP versions, reusable lint and test workflows, local validation commands) and the [ci-release harness](.agents/ci-release.md) for what agents must not run.

---

## Package-specific guidelines

### PHP version and strictness

- Require `"php": "^8.2"` in all packages.
- Every PHP file must start with `declare(strict_types=1);`.
- Use typed properties, parameters, and return types.

### Lint / static analysis (DRY)

See [`.agents/lint-config.md`](.agents/lint-config.md) for shared config invocation patterns, PHPStan level, and the rule against adding per-package lint config files.

### Dev tool configs

Avoid adding per-package configuration files for shared tools (e.g. no `.php-cs-fixer.php` or `phpstan.neon` inside a package unless it genuinely needs to diverge from the root config). Use the root configs.

### Source layout

- Source must live under `src/`.
- There is no build output directory; PHP source is published as-is via PSR-4 autoload.

### PHPDoc

See [`.agents/phpdoc.md`](.agents/phpdoc.md) for conventions (class/method docs, `@throws`, `@param`, `@property`, constants, tone).

### Commit scope

If a commit touches only one package directory (`packages/<pkg-name>/`), use the package folder name as the conventional commit scope: `<type>(<pkg-name>): <message>` (e.g. `docs(cnpj-fmt): update README`, `fix(cpf-val): handle null input`). The foundation package is the exception: its folder is `commons` but its commit scope is `br-utils-commons` (e.g. `feat(br-utils-commons): add helper`).

### Changelog

See the [changelog guide](docs/changelogs.md) for the full workflow (when to add an entry, SemVer bump decision, format, section headings, conciseness rules) and the [changelogs harness](.agents/changelogs.md) for agent constraints. Agents **do** edit `packages/<pkg>/CHANGELOG.md` directly; changelogs are managed manually (not by Changesets).

### API and docs

Use [`.agents/public-api.md`](.agents/public-api.md) as the coordination checklist for any public API change (new class, method signature, option, or namespace). It links to the specialized harnesses for source, PHPDoc, tests, README, and changelog. All README rules are in the [README authoring guide](docs/readme-authoring.md) and the [readme-docs harness](.agents/readme-docs.md).

### CHANGELOG.md

Edit `packages/<pkg>/CHANGELOG.md` following the rules in [`.agents/changelogs.md`](.agents/changelogs.md). Do **not** run `php run release` or `composer run release`; that creates GitHub Releases and is the developer's responsibility.

---

## Agent harnesses

Task-specific instructions live in [`.agents/`](.agents/). The harness catalog (IDs, files, and triggers) is [`.agents/README.md`](.agents/README.md). Read and follow the matching harness file **in full** before starting the task.

A package may define its own `packages/<pkg>/.agents/` or `packages/<pkg>/AGENTS.md`; those override conflicting root harness or README rules for that package (see [Instruction precedence](#instruction-precedence) above).

Human-facing contributor documentation lives under [`docs/`](docs/): architecture, linting, dependencies, CI/release, changelogs, README authoring, and domain parity.

---

## Key paths

| Purpose | Path |
|---------|------|
| Agent harnesses (catalog) | `.agents/` |
| Shared CS fixer config | `.php-cs-fixer.config.php` |
| Shared PHPStan config | `.php-stan.config.neon` |
| CLI entry | `run` (`php run deps`, `php run lint:ci`, etc.) |
| Dev CLI application | `scripts/Application.php` + `scripts/Commands/` |
| Shared helpers | `scripts/helpers.php` |
| Internal dependency graph | `php run deps` (see [`.agents/dependencies.md`](.agents/dependencies.md)) |
| Release command | `php run release` (`scripts/Commands/ReleaseCommand.php`) |
| Git hooks | `.captainhook.config.json` |
| CI / release workflows | `.github/workflows/` |
| Root Composer config | `composer.json` |
| Package Composer config | `packages/*/composer.json` |
| Package changelogs | `packages/*/CHANGELOG.md` |
