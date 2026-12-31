# CPF ↔ CNPJ domain parity

CPF and CNPJ packages mirror each other, with a few intentional divergences and a temporary generation gap while CPF migrates to v2.

## Package pairing

| CPF package | CNPJ counterpart |
|-------------|------------------|
| `cpf-dv` | `cnpj-dv` |
| `cpf-fmt` | `cnpj-fmt` |
| `cpf-gen` | `cnpj-gen` |
| `cpf-val` | `cnpj-val` |
| `cpf-utils` | `cnpj-utils` |

`commons` and `br-utils` are shared/aggregate; no counterpart check needed.

## Migration asymmetry (current state)

CPF and CNPJ are **not** at the same generation. This is a known, temporary divergence being resolved by active migration work:

| Aspect | CPF (current) | CNPJ (current) |
|--------|---------------|----------------|
| **Generation** | v1 (mostly) | v2 |
| **Namespace** | `Lacus\CpfFmt\`, `Lacus\CpfGen\`, etc.; `cpf-dv` → `Lacus\BrUtils\Cpf\` | `Lacus\BrUtils\Cnpj\` |
| **PHP min** | `>=8.1` (v1); `^8.2` (`cpf-dv`) | `^8.2` |
| **Test runner** | PHPUnit 10 (except `cpf-dv` → Pest) | Pest 3 |
| **Exceptions** | Minimal | Full `TypeError` / `RuntimeException` hierarchies |
| **Options class** | None or minimal | Full `*Options` with `onFail`, validation, `DISALLOWED_KEY_CHARACTERS`, etc. |

When **porting a CPF package to v2**, follow the corresponding CNPJ package as the reference implementation and check the branch `feat/cpf-packages-v2`.

## Intentional divergences (not bugs)

| Area | CPF | CNPJ |
|------|-----|------|
| **Input character set** | Digits only (0-9) | Alphanumeric (digits + uppercase A-Z) |
| **Identifier length** | 11 characters | 14 characters |
| **Formatter mask pattern** | `###.###.###-##` | `##.###.###/####-##` |
| **Formatter `slashKey` option** | Not present | Present (separates prefix and branch suffix) |
| **Validator options** | None beyond `onFail` (v1); `onFail` only (cpf-dv) | `type` (`'numeric'` \| `'alphanumeric'`) and `caseSensitive` |
| **Generator options** | `format`, `prefix` | `format`, `prefix`, `type` (`'numeric'` \| `'alphabetic'` \| `'alphanumeric'`) |
| **DV algorithm** | Numeric modulo-11 on each digit | Weighted sum using char-code values; branch ID validation |
| **Default hidden range** | v1: positions 3-10; v2 target: 3-9 | Positions 5-13 |
| **Alphanumeric support** | Not applicable | Full support (introduced in 2026) |

Do not "fix" these toward CPF behavior without explicit product intent.

## Key files for comparison

| Concern | CPF | CNPJ |
|---------|-----|------|
| DV algorithm | `packages/cpf-dv/src/CpfCheckDigits.php` | `packages/cnpj-dv/src/CnpjCheckDigits.php` |
| Formatter | `packages/cpf-fmt/src/CpfFormatter.php` | `packages/cnpj-fmt/src/CnpjFormatter.php` |
| Formatter options | `packages/cpf-fmt/src/CpfFormatterOptions.php` | `packages/cnpj-fmt/src/CnpjFormatterOptions.php` |
| Validator options | None (v1, no options class) | `packages/cnpj-val/src/CnpjValidatorOptions.php` |
| Generator options | `packages/cpf-gen/src/CpfGeneratorOptions.php` (v1) | `packages/cnpj-gen/src/CnpjGeneratorOptions.php` |
| Aggregator class | `packages/cpf-utils/src/CpfUtils.php` | `packages/cnpj-utils/src/CnpjUtils.php` |
