# CPF ↔ CNPJ domain parity

CPF and CNPJ packages mirror each other, with intentional divergences listed below. Both domains follow the v2 conventions.

## Package pairing

| CPF package | CNPJ counterpart |
|-------------|------------------|
| `cpf-dv` | `cnpj-dv` |
| `cpf-fmt` | `cnpj-fmt` |
| `cpf-gen` | `cnpj-gen` |
| `cpf-val` | `cnpj-val` |
| `cpf-utils` | `cnpj-utils` |

`commons` and `br-utils` are shared/aggregate; no counterpart check needed.

## Shared conventions

| Aspect | CPF and CNPJ |
|--------|--------------|
| **Namespace** | `Lacus\BrUtils\Cpf\` / `Lacus\BrUtils\Cnpj\` for leaf and domain aggregator packages |
| **PHP min** | `^8.2` |
| **Test runner** | Pest 3 |
| **Exceptions** | Full `TypeError` / `Exception` hierarchies (`*TypeError` extends `\TypeError`, `*Exception` extends `\Exception`, both expose `getName()`) |
| **Options** | `*Options` classes with `const` defaults, constructor validation, `overrides`, magic property access, and `getAll()` / `set()`; formatter options include `onFail` |

## Intentional divergences (not bugs)

| Area | CPF | CNPJ |
|------|-----|------|
| **Input character set** | Digits only (0-9) | Alphanumeric (digits + uppercase A-Z) |
| **Identifier length** | 11 characters | 14 characters |
| **Formatter mask pattern** | `###.###.###-##` | `##.###.###/####-##` |
| **Formatter `slashKey` option** | Not present | Present (separates prefix and branch suffix) |
| **Validator options** | None | `type` (`'numeric'` \| `'alphanumeric'`) and `caseSensitive` |
| **Generator options** | `format`, `prefix` | `format`, `prefix`, `type` (`'numeric'` \| `'alphabetic'` \| `'alphanumeric'`) |
| **DV algorithm** | Numeric modulo-11 on each digit | Weighted sum using char-code values; branch ID validation |
| **Default hidden range** | Positions 3-10 (inclusive) | Positions 5-13 (inclusive) |
| **Alphanumeric support** | Not applicable | Full support (introduced in 2026) |

Do not "fix" these toward CPF behavior without explicit product intent.

## Key files for comparison

| Concern | CPF | CNPJ |
|---------|-----|------|
| DV algorithm | `packages/cpf-dv/src/CpfCheckDigits.php` | `packages/cnpj-dv/src/CnpjCheckDigits.php` |
| Formatter | `packages/cpf-fmt/src/CpfFormatter.php` | `packages/cnpj-fmt/src/CnpjFormatter.php` |
| Formatter options | `packages/cpf-fmt/src/CpfFormatterOptions.php` | `packages/cnpj-fmt/src/CnpjFormatterOptions.php` |
| Validator | `packages/cpf-val/src/CpfValidator.php` | `packages/cnpj-val/src/CnpjValidator.php` |
| Validator options | None (no options class) | `packages/cnpj-val/src/CnpjValidatorOptions.php` |
| Generator options | `packages/cpf-gen/src/CpfGeneratorOptions.php` | `packages/cnpj-gen/src/CnpjGeneratorOptions.php` |
| Aggregator class | `packages/cpf-utils/src/CpfUtils.php` | `packages/cnpj-utils/src/CnpjUtils.php` |
