# lacus/cpf-utils

## 2.0.0

### 🎉 v2 at a glance 🎊

- 🆕 **Bundled v2 packages** — Upgraded `lacus/cpf-fmt`, `lacus/cpf-gen`, and `lacus/cpf-val` v2 dependencies bring options objects, per-call overrides, structured errors, and functional helpers under `Lacus\BrUtils\Cpf\`.
- ⚙️ **Configurable defaults** — `CpfUtils` accepts formatter and generator options objects or arrays; per-call options override instance defaults for one call.
- 🛡️ **Structured errors** — Typed `TypeError` / `Exception` hierarchies from the bundled packages propagate through the façade.

### BREAKING CHANGES

- **Namespace** — Public API moved from `Lacus\CpfUtils\` to `Lacus\BrUtils\Cpf\`; update `use` imports for `CpfUtils` and for instances returned by `getFormatter()`, `getGenerator()`, and `getValidator()`.
- **PHP & dependencies** — Minimum PHP version is now `^8.2`; requires `lacus/cpf-fmt`, `lacus/cpf-gen`, and `lacus/cpf-val` `~2.0.0`.
- **Removed helpers** — Autoloaded `cpf_fmt()`, `cpf_gen()`, and `cpf_val()` were removed from this package; call `CpfUtils` methods or use the bundled package helpers directly.
- **Removed thin subclasses** — Local `CpfFormatter`, `CpfGenerator`, and `CpfValidator` wrappers were removed; import them from the bundled packages under `Lacus\BrUtils\Cpf\`.
- **Bundled component API** — Inherits v2 changes from `lacus/cpf-fmt`, `lacus/cpf-gen`, and `lacus/cpf-val`: `format()` and `isValid()` accept `string|list<string>` and throw typed input errors; `format()` adds `encode` and `CpfFormatterOptions`; `generate()` adds `CpfGeneratorOptions`; repeated-digit prefixes and CPFs are rejected; formatter `onFail` defaults to `''`.

### New features

- **Bundled resources** — Formatter, generator, and validator classes, options objects, exceptions, and functional helpers are available after installing only `lacus/cpf-utils`.
- **Per-call overrides** — `format()` and `generate()` accept per-call options merged over instance defaults for one call.
- **Array input** — `format()` and `isValid()` concatenate a `list<string>`.
- **Validator reuse** — `cpf_val()` keeps the `CpfValidator` instance alive across calls (from `lacus/cpf-val` v2).

## 1.1.1

### Patch Changes

- **Dependency constraints** — Changed internal dependency version constraints from caret to tilde notation for more predictable feature propagation.

## 1.1.0

### Improvements

- **README banner**: Updated package cover image on the README.

## 1.0.0

### Stable v1 API

First stable release of **`lacus/cpf-utils`** — unified CPF formatting, generation, and validation in one package.

- **API namespace**: `Lacus\CpfUtils\`.
- **Main resources**:
  - `cpf_fmt()`, `cpf_gen()`, `cpf_val()` (autoloaded helpers)
  - `CpfUtils`
  - `CpfFormatter`, `CpfGenerator`, `CpfValidator` (thin subclasses of `lacus/cpf-fmt`, `lacus/cpf-gen`, and `lacus/cpf-val`)
- **Unified façade**: `CpfUtils::format()`, `::generate()`, and `::isValid()` delegate to bundled components; constructor accepts `formatter` and `generator` option arrays.
- **Component access**: `getFormatter()`, `getGenerator()`, and `getValidator()` expose the underlying instances for direct use.
- **Scope**: numeric CPF only (11 digits).
- **Dependencies**: `lacus/cpf-fmt` `^1.0`, `lacus/cpf-gen` `^1.0`, `lacus/cpf-val` `^1.0`.
- **Runtime**: PHP `>=8.1`.
- **Testing**: PHPUnit-based suite.
