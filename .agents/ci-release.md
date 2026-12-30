---
id: ci-release
title: CI and release awareness
scope: .github/workflows/
triggers:
  - editing CI or release workflow files
  - understanding the build and test pipeline
  - verifying local changes before claiming done
  - investigating a CI failure
---

# ci-release

Read the [CI and release guide](../docs/ci-release.md) before editing workflows; it covers CI matrices, reusable lint/test workflows, release and subtree-sync workflows, and local validation commands. Agents do **not** run releases.

## Repository constraints

- **Do not run** `php run release`, `composer run release`, create GitHub Releases, or push git tags. Only the developer (via the release workflow) does that.
- CI workflow edits must stay within `.github/workflows/`.
- Do not add secrets, tokens, or credentials to workflow files.
- Before claiming any implementation task is done, validate locally with the commands in [Local validation commands](../docs/ci-release.md#local-validation-commands).

## When to edit workflow files

Edit `.github/workflows/ci.yml`, `.github/workflows/.lint.yml`, `.github/workflows/.test.yml`, or `.github/workflows/release.yml` only when:
- Adding a new job or check required by a tooling decision.
- Bumping a pinned action version after developer approval.
- Fixing a broken workflow step.

Workflow file changes are dev-only and do **not** require a CHANGELOG entry.

## Reference

| Concern | Path |
|---------|------|
| Contributor guide | [`docs/ci-release.md`](../docs/ci-release.md) |
| CI entry | `.github/workflows/ci.yml` |
| Reusable lint workflow | `.github/workflows/.lint.yml` |
| Reusable test workflow | `.github/workflows/.test.yml` |
| Release workflow | `.github/workflows/release.yml` |
| Subtree sync | `.github/workflows/subtrees-sync.yml` |
| CLI router | `run` (`php run lint:ci`, `php run release`, etc.) |
| Release command | `php run release` (`scripts/Commands/ReleaseCommand.php`) |
| Changelog harness | [`changelogs.md`](changelogs.md) |
