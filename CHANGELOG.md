# lacus/cpf-fmt

## 2.0.0

### 🎉 v2 at a glance 🎊

- 🛡️ **Structured errors** — Typed `CpfFormatterTypeError` and `CpfFormatterException` hierarchies with concrete subclasses for clearer error handling.
- ⚙️ **Flexible options API** — Pass `CpfFormatterOptions` or named parameters to `CpfFormatter`, `cpf_fmt()`, and `format()`, with per-call overrides.

### BREAKING CHANGES

- **Namespace** — Public API moved from `Lacus\CpfFmt\` to `Lacus\BrUtils\Cpf\`; update `use` statements and autoload expectations.
- **PHP & dependencies** — Minimum PHP version is now `^8.2` and runtime dependency `lacus/br-utils-commons` (`^1.0`) was added.
- **Input type** — `CpfFormatter::format()` and `cpf_fmt()` accept `string|list<string>` (arrays are concatenated); other values throw `CpfFormatterInputTypeError`.
- **`onFail` callback** — Signature is `Closure(mixed $value, CpfFormatterException $exception): string`; default returns `''` and length failures pass `CpfFormatterInputLengthException` instead of `InvalidArgumentException`. To restore old behavior, pass `onFail: fn ($value) => $value`.
- **Options API** — `CpfFormatterOptions::merge()` and getters/setters were removed; use constructor `overrides`, `set()`, and properties via `__get`/`__set` instead.

### New features

- **URL encoding & masking** — New `encode` option and placeholder-based masking with multi-character `hiddenKey` support.

## 1.0.0

### Stable v1 API

The first major release of **`lacus/cpf-fmt`** under namespace **`Lacus\CpfFmt`**, focused on **numeric** CPF formatting (11 digits).

- **`CpfFormatter`**: Formats a CPF string into the usual `XXX.XXX.XXX-XX` pattern (with configurable separators).
- **`CpfFormatterOptions`**: Options for `escape`, `hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`, `dotKey`, `dashKey`, and `onFail`; **`merge()`** for per-call overrides from `format()`.
- **`cpf_fmt()`**: Helper that instantiates `CpfFormatter` and calls `format()` with the same option parameters.
- **`CPF_LENGTH`**: Global constant `11` in `cpf-fmt.php` (aligned with `Lacus\CpfFmt` autoload).
- **Invalid length**: Invoked `onFail` with **`InvalidArgumentException`** as the second argument; default callback returned the **original input string**.
- **Numeric-only input**: Stripped non-digits; required exactly **11 digits** after stripping.
- **PHP**: PHP **≥ 8.1**; no external package dependencies.
- **Tests**: PHPUnit with shared test cases trait.
