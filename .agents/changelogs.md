---
id: changelogs
title: Changelog entries
scope: packages/*/CHANGELOG.md
triggers:
  - creating or editing a CHANGELOG.md entry
  - deciding whether a change needs a changelog entry
  - choosing a SemVer bump level
  - reviewing changelog entries before release
---

# changelogs

Update `packages/<pkg>/CHANGELOG.md` using the [changelog guide](../docs/changelogs.md). It covers latest-tag lookup, dev-only vs user-facing classification, the SemVer table, format, conciseness rules, and examples.

## Repository constraints

- `packages/<pkg>/CHANGELOG.md` files are the **only** files agents create or edit in this workflow.
- Do **not** run `php run release`, `composer run release`, create GitHub Releases, or push git tags. Only the developer does that.
- Do **not** edit released sections; once tagged, history is immutable.
- Do **not** edit the top-level `# lacus/<pkg>` heading.
- All `git tag` and SemVer lookups must run from inside the PHP repo.

## Checklist

- [ ] Latest released tag checked with `git tag -l "$(jq -r '.name' packages/<pkg>/composer.json)@*" | sort -V | tail -n 3` (tags use the Composer name, e.g. `lacus/br-utils-commons@1.0.0` for `commons`)
- [ ] Top-most `## x.y.z` section compared against the latest tag (prepend vs refine/promote)
- [ ] Dev-only changes skipped; only user-facing changes documented
- [ ] SemVer level chosen cumulatively since the latest released tag (never downgraded)
- [ ] Format and section headings match the existing changelog
- [ ] Conciseness rules applied (one sentence per bullet, bold topic, backticks, ≤ 8 bullets)

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).

## Reference

| Concern | Path |
|---------|------|
| Contributor guide | [`docs/changelogs.md`](../docs/changelogs.md) |
| Format reference | `packages/cnpj-fmt/CHANGELOG.md` |
| DV format reference | `packages/cpf-dv/CHANGELOG.md` |
| Tag lookup | `git tag -l "$(jq -r '.name' packages/<pkg>/composer.json)@*" \| sort -V` |
