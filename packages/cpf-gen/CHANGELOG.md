# lacus/cpf-gen

## 2.0.0

### 🎉 v2 at a glance 🎊

- **Class-based API** — `CpfGenerator` holds default options and merges per-call overrides; `cpf_gen()` stays as the one-shot helper.
- **Structured errors** — Typed `CpfGeneratorTypeError` and `CpfGeneratorException` hierarchies cover prefix validation and option-type errors; unknown option properties still throw `InvalidArgumentException`.
- **Per-call options** — Constructors and `generate()` accept named options or a `CpfGeneratorOptions` instance, with invalid option types reported via `CpfGeneratorOptionsTypeError`.

### BREAKING CHANGES

- **Namespace & PHP** — Public API moved from `Lacus\CpfGen\` to `Lacus\BrUtils\Cpf\`; update `use` imports, and minimum version is now PHP `^8.2`.
- **Generation engine** — Internal `CpfGeneratorVerifierDigit` removed; runtime requires `lacus/br-utils-commons` `^1.0` and `lacus/cpf-dv` `~2.0.0`, and check digits come from `CpfCheckDigits`.
- **Options model** — `merge()`, `isFormatting()`, `setFormat()`, and `getPrefix()`/`setPrefix()` were replaced by property-based options (`format`, `prefix`), `overrides`, `set()`, and `getAll()`; `set()` mutates the existing instance (use `new CpfGeneratorOptions(overrides: [...])` for a separate copy), and the namespaced `CPF_LENGTH` constant moved to `CpfGeneratorOptions::CPF_LENGTH`.
- **Call signatures** — `CpfGenerator`, `generate()`, and `cpf_gen()` now take `?CpfGeneratorOptions` first instead of positional `format`/`prefix`; use named arguments (e.g. `cpf_gen(format: true, prefix: '123')`).
- **Prefix validation** — Prefixes longer than 9 digits are truncated instead of throwing; zeroed base IDs and 9 repeated digits now throw `CpfGeneratorOptionPrefixInvalidException`.

## 1.0.0

### Stable v1 API

First stable release of **`lacus/cpf-gen`** focused on numeric CPF generation.

- **API namespace**: `Lacus\CpfGen\`.
- **Main resources**:
  - `cpf_gen()`
  - `CpfGenerator`
  - `CpfGeneratorOptions`
  - `CpfGeneratorVerifierDigit`
- **Generation scope**:
  - Numeric-only generation.
  - Optional output formatting (`XXX.XXX.XXX-XX`).
  - Prefix-based generation for numeric seeds (1–9 digits).
- **Validation model**:
  - Option errors handled by generic exceptions.
- **Runtime**: PHP `>=8.1`.
- **Testing**: PHPUnit-based suite.
