---
id: readme-docs
title: Package README authoring
scope: packages/*/README.md, packages/*/README.pt.md
triggers:
  - creating or updating a package README
  - rewriting or reviewing README.md or README.pt.md
  - editing the root PHP repository README
  - package or repository documentation
  - translating README to Portuguese (README.pt.md)
---

# readme-docs

Read the [README authoring guide](../docs/readme-authoring.md) before writing or editing `README.md` or `README.pt.md` files under `packages/<pkg>/`. It covers section order, header block, badges, the PHP Support table, Usage/API templates, footer boilerplate, writing style, and reference packages.

## Repository constraints

- The root `README.md` at `php/README.md` documents `lacus/br-utils`. Edit it directly; there is no lint-staged sync between the root and a package subdirectory.
- English `README.md` is the source of truth; every change must be mirrored in that package's `README.pt.md`, **except** the badges row and the `## PHP Support` section (English only). The foundation `commons` package is English-only.
- Package `CHANGELOG.md` files are edited manually. READMEs link to the changelog in the footer only; do not recap changelog content.
- All paths are relative to the repo root.

## Before writing

1. Check for `packages/<pkg>/AGENTS.md` and `packages/<pkg>/.agents/`; apply package-level overrides when present.
2. Read `packages/<pkg>/composer.json` for the Packagist name and description.
3. Read `src/` to list public classes, functions, constants, and namespaces accurately.
4. Skim tests in `tests/` for realistic examples.
5. Identify the **package archetype** in the [README authoring guide](../docs/readme-authoring.md#package-archetypes); section depth depends on it.
6. Check sibling packages for the same domain (e.g. `cnpj-fmt` when documenting `cpf-utils`).

## Workflow checklist

- [ ] Archetype identified (foundation / single-purpose / aggregator)
- [ ] Packagist name matches composer.json "name"
- [ ] All public exports documented under ## API
- [ ] PHP Support table versions match composer.json "require" php version
- [ ] Installation shows composer require
- [ ] Import section shows all needed use statements
- [ ] Options table defaults match source code constants
- [ ] Error behavior (throw vs onFail) is explicit
- [ ] Sub-package README links present (aggregators)
- [ ] CHANGELOG footer links to packages/<pkg>/CHANGELOG.md
- [ ] README.pt.md link present (all packages except the English-only `commons` foundation)
- [ ] README.pt.md updated when README.md changes
- [ ] README.pt.md omits badges row and ## Suporte a PHP
- [ ] Footer boilerplate unchanged

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).

## Reference

| Concern | Path |
|---------|------|
| Contributor guide | [`docs/readme-authoring.md`](../docs/readme-authoring.md) |
| Formatter example | `packages/cnpj-fmt/README.md` |
| Validator example | `packages/cnpj-val/README.md` |
| Generator example | `packages/cnpj-gen/README.md` |
| Check digits example | `packages/cnpj-dv/README.md` |
| Domain aggregator example | `packages/cnpj-utils/README.md` |
| Top-level aggregator example | `packages/br-utils/README.md` |
