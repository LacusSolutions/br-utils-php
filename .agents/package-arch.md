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

- All packages use the **v2** generation: CPF and CNPJ packages share domain namespaces (`Lacus\BrUtils\{Cpf|Cnpj}\`), leaf packages are bundled by aggregators under the same namespace, and the foundation package uses `Lacus\BrUtils\Commons\`.
- Every PHP file starts with `declare(strict_types=1);` and uses typed properties, parameters, and return types.
- All paths are relative to the repo root.

## Checklist

- [ ] `src/` layout matches the archetype (DV / Val / Fmt / Gen / Foundation / Aggregator) per the [architecture guide](../docs/architecture.md#canonical-src-layout)
- [ ] Namespace matches the package domain: `Lacus\BrUtils\{Cpf|Cnpj}\` for CPF/CNPJ packages or `Lacus\BrUtils\Commons\` for the foundation package
- [ ] `declare(strict_types=1);` at the top of every file
- [ ] snake_case helper present for Val/Fmt/Gen; class is the primary entry point for DV; aggregators expose only their façade class (leaf helpers are bundled from the leaf packages)
- [ ] Type errors throw `*TypeError`; formatter length failures call `onFail`; generator option/business-rule failures throw `*Exception`; invalid validator data returns `false`
- [ ] `Exceptions/` defines abstract base + concrete subclasses
- [ ] Options class uses `const` defaults, `overrides` merging, and magic `@property` access; constructor validates and throws
- [ ] `Enums/` present where the domain has configurable modes (CNPJ Gen/Val); CPF has no enums
- [ ] PHPDoc on all exported symbols per [phpdoc harness](phpdoc.md)
- [ ] Tests per [unit-tests harness](unit-tests.md)

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).
