---
id: package-arch
title: Package implementation architecture
scope: packages/*/src/**/*.php
triggers:
  - implementing or changing package source code
  - adding a new class, exception, or option
  - designing or reviewing src/ layout
  - adding error handling (throwing vs onFail)
  - changing or adding snake_case helper functions
  - working on Exceptions/ or Enums/ subdirectories
---

# package-arch

Read the [architecture guide](../docs/architecture.md) before editing `src/` in any `packages/*` package. It covers the canonical `src/` layouts, archetypes, error-handling model, `Exceptions/` and Options patterns, and reference packages.

## Repository constraints

- New and migrated packages target the **v2** generation (`Lacus\BrUtils\{Cpf|Cnpj}\`); v1 CPF packages follow their existing legacy conventions until migrated.
- Every PHP file starts with `declare(strict_types=1);` and uses typed properties, parameters, and return types.
- All paths are relative to the repo root.

## Checklist

- [ ] `src/` layout matches the archetype (DV / Val / Fmt / Gen / Foundation / Aggregator) per the [architecture guide](../docs/architecture.md#canonical-src-layout)
- [ ] v2 namespace used: `Lacus\BrUtils\{Cpf|Cnpj}\` (not legacy `Lacus\CpfFmt\` etc.)
- [ ] `declare(strict_types=1);` at the top of every file
- [ ] snake_case helper present for Val/Fmt/Gen; class is the primary entry point for DV
- [ ] Type errors throw `*TypeError`; length/business-rule failures call `onFail`
- [ ] `Exceptions/` defines abstract base + concrete subclasses
- [ ] Options class uses `const` defaults; constructor validates and throws
- [ ] `Enums/` added for Gen and Val packages only
- [ ] PHPDoc on all exported symbols per [phpdoc harness](phpdoc.md)
- [ ] Tests per [unit-tests harness](unit-tests.md)

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).
