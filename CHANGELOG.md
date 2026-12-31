# lacus/cpf-val

## 2.0.0

### BREAKING CHANGES

- **Namespace migration** — Public API moved from `Lacus\CpfVal\` to `Lacus\BrUtils\Cpf\`; update `use` imports for `CpfValidator` and `cpf_val()`.
- **Drop support to PHP v8.1** — Minimum version for the package is now **PHP 8.2** (`^8.2`).
- **`CPF_LENGTH` constant** — Removed from `cpf-val.php`; use `CpfValidator::CPF_LENGTH` instead.
- **`cpf_val()` / `isValid()` signatures** — Accept `string|list<string>` and throw `CpfValidatorInputTypeError` for invalid input types instead of a native `TypeError`; v1 accepted only a single `string`.
- **Dependencies** — Requires `lacus/cpf-dv` `~2.0.0` and `lacus/br-utils-commons` `^1.0`; validation delegates to `CpfCheckDigits`, rejects repeated-digit sequences, and drops `lacus/cpf-gen`.

### New features

- **Exception hierarchy** — `CpfValidatorTypeError` (with `CpfValidatorInputTypeError`) and `CpfValidatorException` expose `getName()`.
- **Array input** — `isValid()` and `cpf_val()` concatenate a `list<string>` before validation.
- **`cpf_val()` reuse** — The `CpfValidator` instance is kept alive and reused across calls.

## 1.0.1

### Patch Changes

- **Dependency constraints** — Changed internal dependency version constraints from caret to tilde notation for more predictable feature propagation.

## 1.0.0

### Stable v1 API

First stable release of **`lacus/cpf-val`** focused on CPF checksum validation.

- **API namespace**: `Lacus\CpfVal\`.
- **Main resources**:
  - `cpf_val()`
  - `CpfValidator`
  - `CPF_LENGTH`
- **Validation scope**:
  - 11-digit CPF with first and second verifier digits checked against the official algorithm.
  - Masked or plain input supported by stripping non-digits before validation.
- **Verifier digits**:
  - Calculations reuse `CpfGeneratorVerifierDigit` from **`lacus/cpf-gen`** `^1.0`.
- **Return model**:
  - Ordinary validation failures return `false` (no exceptions for invalid CPF).
- **Runtime**: PHP `>=8.1`.
- **Testing**: PHPUnit-based suite.
