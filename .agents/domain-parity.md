---
id: domain-parity
title: CPF ↔ CNPJ domain parity
scope: packages/cpf-*/src/, packages/cnpj-*/src/
triggers:
  - porting a CPF feature to CNPJ (or vice versa)
  - reviewing a PR that touches cpf-* and cnpj-* symmetrically
  - checking whether a CNPJ counterpart exists for a CPF change
  - deciding whether a divergence is intentional
---

# domain-parity

Use this harness when a change touches CPF packages and you need to know whether the symmetric CNPJ package requires the same change, or when reviewing whether the two domains stay in sync. The [domain parity guide](../docs/domain-parity.md) lists package pairing, migration asymmetry, intentional divergences, and key comparison files.

## Repository constraints

- **Always check the counterpart.** When you change a `cpf-*` package, verify that the `cnpj-*` counterpart exists and whether parity applies or divergence is intentional.
- Do **not** silently skip the counterpart. Either apply the symmetric change or document why it doesn't apply.
- Intentional divergences are cataloged in [`docs/domain-parity.md`](../docs/domain-parity.md#intentional-divergences-not-bugs); they are not bugs.

## Parity workflow

When changing a `cpf-*` package:

1. Identify the CNPJ counterpart in the [pairing table](../docs/domain-parity.md#package-pairing).
2. Check if the same issue or feature applies to the CNPJ package (same archetype, same `src/` structure per [package-arch harness](package-arch.md)).
3. If parity applies → open or note a corresponding change for `cnpj-*`.
4. If divergence is intentional → no action needed; note it in the CHANGELOG body if user-visible.
5. If unsure → ask the developer.

## Symmetry checklist

When a feature or fix is applied to one domain, verify the following in the counterpart:

- [ ] Same change in the main class if logic is symmetric
- [ ] Same change in the options class if a new option is added
- [ ] Same new exception class in `Exceptions/` if a new error case is introduced
- [ ] Same `@throws` annotation in PHPDoc per [phpdoc harness](phpdoc.md)
- [ ] Same test cases per [unit-tests harness](unit-tests.md)
- [ ] Both packages included in CHANGELOG entries if user-facing per [changelogs harness](changelogs.md)
- [ ] Both READMEs updated per [readme-docs harness](readme-docs.md) if options or defaults change

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).
