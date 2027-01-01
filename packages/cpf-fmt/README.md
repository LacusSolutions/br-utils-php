![cpf-fmt for PHP](https://br-utils.vercel.app/img/cover_cpf-fmt.jpg)

[![Packagist Version](https://img.shields.io/packagist/v/lacus/cpf-fmt)](https://packagist.org/packages/lacus/cpf-fmt)
[![Packagist Downloads](https://img.shields.io/packagist/dm/lacus/cpf-fmt)](https://packagist.org/packages/lacus/cpf-fmt)
[![PHP Version](https://img.shields.io/packagist/php-v/lacus/cpf-fmt)](https://www.php.net/)
[![Test Status](https://img.shields.io/github/actions/workflow/status/LacusSolutions/br-utils-php/ci.yml?label=ci/cd)](https://github.com/LacusSolutions/br-utils-php/actions)
[![Last Update Date](https://img.shields.io/github/last-commit/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php)
[![Project License](https://img.shields.io/github/license/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE)

> 🌎 [Acessar documentação em português](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.pt.md)

A PHP utility to format CPF (Brazilian Individual Taxpayer Registry) numbers.

## PHP Support

| ![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white) | ![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white) | ![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white) | ![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white) |
| --- | --- | --- | --- |
| Passing ✔ | Passing ✔ | Passing ✔ | Passing ✔ |

## Features

- ✅ **Numeric CPF**: Formats 11-digit CPF numbers, including leading zeros
- ✅ **Flexible input**: Accepts `string` or `list<string>`; array elements are concatenated in order
- ✅ **Format agnostic**: Strips non-digit characters from string input
- ✅ **Custom delimiters**: `dotKey` and `dashKey` may be empty, single- or multi-character strings
- ✅ **Masking**: Optional hiding of a digit range with a configurable replacement string (`hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`)
- ✅ **HTML & URL output**: Optional `escape` (HTML entities) and `encode` (URI component encoding, similar to JavaScript `encodeURIComponent`)
- ✅ **Length errors without throwing**: Invalid length after sanitization is handled via `onFail` (default returns an empty string)
- ✅ **Minimal dependencies**: Only [`lacus/br-utils-commons`](https://packagist.org/packages/lacus/br-utils-commons)
- ✅ **Error handling**: Type errors for wrong API use; option validation via dedicated exceptions

## Installation

```bash
# using Composer
$ composer require lacus/cpf-fmt
```

## Import

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;

use function Lacus\BrUtils\Cpf\cpf_fmt;
```

## Quick start

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;

$formatter = new CpfFormatter();

$formatter->format('12345678910');   // '123.456.789-10'
$formatter->format('03603568195');   // '036.035.681-95'
```

## Usage

The main entry points are the class `CpfFormatter`, the options value object `CpfFormatterOptions`, and the helper `cpf_fmt()`.

### `CpfFormatter`

- **`__construct`**: Optional default formatting options. The first parameter may be `null` or a `CpfFormatterOptions` instance (that exact instance is stored; mutating it later affects subsequent `format` calls that do not pass per-call options). You may also pass option fields as named parameters (`hidden`, `hiddenKey`, `dotKey`, …). If the first argument is not a `CpfFormatterOptions` instance, a new `CpfFormatterOptions` is built from those named values. Example: `new CpfFormatter(hidden: true, dotKey: '_')`.
- **`getOptions()`**: Returns the instance’s `CpfFormatterOptions` (same object as used internally).
- **`format`**: `format(string|list<string> $cpfInput, ?CpfFormatterOptions|array $options, …named options…): string`

  Input is normalized by removing non-digit characters. If the sanitized length is not exactly **11**, the **`onFail`** callback is invoked with the original input and a `CpfFormatterInputLengthException`; its return value is the result (nothing is thrown for length).

  If the input is not a `string` or a `list` of strings, **`CpfFormatterInputTypeError`** is thrown.

  Per-call options are merged over the instance defaults for that call only (instance defaults are unchanged). You can pass a `CpfFormatterOptions` instance or an associative array as the second argument, in addition to named parameters; the `options` argument wins over named parameters when both are set.

### `CpfFormatterOptions`

Holds all formatter settings. Construct with named parameters, optional `overrides` (list of arrays and/or other `CpfFormatterOptions` instances, merged in order). Exposes properties via magic `__get` / `__set` (`hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`, `dotKey`, `dashKey`, `escape`, `encode`, `onFail`).

- **`getAll()`**: Returns a shallow array snapshot of all options.
- **`set(...)`**: Updates multiple fields at once; returns `$this`.
- **`setHiddenRange(?int $hiddenStart, ?int $hiddenEnd)`**: Validates indices in **`[0, 10]`** (inclusive); if `hiddenStart > hiddenEnd`, values are swapped. `null` arguments fall back to defaults (`DEFAULT_HIDDEN_START` / `DEFAULT_HIDDEN_END`).
- **`getDefaultOnFail()`**: Returns the package default `onFail` closure (returns `''` for invalid length).

**`hiddenStart` / `hiddenEnd`**: Indices refer to the **11-digit normalized CPF string** (before inserting punctuation). The inclusive range is replaced internally by placeholders, then `hiddenKey` is substituted (supports multi-character keys and empty string).

**Key options** (`hiddenKey`, `dotKey`, `dashKey`): Must be strings and must not contain any character in `CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS` (reserved for internal formatting).

### Functional helper

`cpf_fmt()` builds a new `CpfFormatter` from the same constructor parameters (starting at the optional options / named args) and calls `format($cpfInput)` once. Use named arguments for options: e.g. `cpf_fmt($cpf, hidden: true)` or `cpf_fmt($cpf, dotKey: '')`.

```php
$cpf = '12345678910';

cpf_fmt($cpf);                 // '123.456.789-10'
cpf_fmt($cpf, hidden: true);   // '123.***.***-**'
cpf_fmt(                       // '123456789_10'
  $cpf,
  dotKey: '',
  dashKey: '_',
);
```

### Object-oriented examples

```php
$formatter = new CpfFormatter();
$cpf = '12345678910';

$formatter->format($cpf);   // '123.456.789-10'
$formatter->format(         // '123.###.###-##'
    $cpf,
    hidden: true,
    hiddenKey: '#',
    hiddenStart: 3,
    hiddenEnd: 10
);
```

Default options on the instance; per-call overrides:

```php
$formatter = new CpfFormatter(hidden: true);

$formatter->format($cpf);                  // uses instance masking
$formatter->format($cpf, hidden: false);   // this call only: unmasked
$formatter->format($cpf);                  // back to instance defaults
```

### Input formats

**String:** Raw digits or an already formatted CPF (e.g. `123.456.789-10`, `809 765 110 61`). Non-digit characters are removed.

**Array of strings:** Each element must be a string; values are concatenated (e.g. per digit, grouped segments, or mixed with punctuation — all are stripped during normalization). Non-string elements are not allowed.

### Formatting options

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `hidden` | `?bool` | `false` | When `true`, replaces the inclusive index range `[hiddenStart, hiddenEnd]` on the normalized 11-digit string before punctuation is applied |
| `hiddenKey` | `?string` | `'*'` | Replacement for each hidden position (may be multi-character or empty); must not use disallowed key characters |
| `hiddenStart` | `?int` | `3` | Start index `0`–`10` (inclusive) |
| `hiddenEnd` | `?int` | `10` | End index `0`–`10` (inclusive); if `hiddenStart > hiddenEnd`, they are swapped |
| `dotKey` | `?string` | `'.'` | Separator between groups `XXX` / `XXX` / `XXX` |
| `dashKey` | `?string` | `'-'` | Separator before the last two digits |
| `escape` | `?bool` | `false` | When `true`, HTML-escapes the final string (`HtmlUtils::escape`) |
| `encode` | `?bool` | `false` | When `true`, URL-encodes the final string (`UrlUtils::encodeUriComponent`) |
| `onFail` | `?\Closure` | see below | `Closure(mixed $value, CpfFormatterException $e): string` — used when sanitized length ≠ 11 |

Default **`onFail`** returns an empty string. The exception passed for length failures is **`CpfFormatterInputLengthException`** (`actualInput`, `evaluatedInput`, `expectedLength`).

### Errors & exceptions

- **Wrong input type** (not `string` or `list<string>`): **`CpfFormatterInputTypeError`** — extends **`CpfFormatterTypeError`** (extends PHP `TypeError`).
- **Invalid option types or values when constructing or merging options**: **`CpfFormatterOptionsTypeError`**, **`CpfFormatterOptionsHiddenRangeInvalidException`**, **`CpfFormatterOptionsForbiddenKeyCharacterException`** — extend **`CpfFormatterTypeError`** or **`CpfFormatterException`** as appropriate.

Length mismatch does **not** throw from `format()`; handle it inside **`onFail`**.

```php
use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputLengthException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;

try {
    (new CpfFormatter())->format(12345);
} catch (CpfFormatterInputTypeError $e) {
    echo $e->getMessage();
}

$out = (new CpfFormatter())->format(
    'short',
    onFail: static fn ($value, CpfFormatterInputLengthException $e) => 'invalid'
);
```

### Other available resources

- **`CPF_LENGTH`**: `11` — `CpfFormatterOptions::CPF_LENGTH`, and global `Lacus\BrUtils\Cpf\CPF_LENGTH` when the autoloaded `cpf-fmt.php` file is loaded.
- **`CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS`**: Characters forbidden in `hiddenKey`, `dotKey`, `dashKey`.
- **`CpfFormatterOptions::getDefaultOnFail()`**: Shared default failure callback.

## API

- **`CpfFormatter`**: Main formatter class. Accepts default options in the constructor, exposes `getOptions()`, and formats input via `format()`.
- **`CpfFormatterOptions`**: Options value object for `CpfFormatter` (`hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`, `dotKey`, `dashKey`, `escape`, `encode`, `onFail`). Methods: `getAll()`, `set()`, `setHiddenRange()`, `getDefaultOnFail()`; constants: `CPF_LENGTH`, `DEFAULT_*`, `DISALLOWED_KEY_CHARACTERS`.
- **`cpf_fmt()`**: One-shot helper that constructs a `CpfFormatter` and calls `format()`.
- **`CPF_LENGTH`**: `11` — CPF digit count (`CpfFormatterOptions::CPF_LENGTH` and namespace constant in `cpf-fmt.php`).
- **Exceptions**:
  - `CpfFormatterTypeError` (extends `TypeError`): `CpfFormatterInputTypeError`, `CpfFormatterOptionsTypeError`.
  - `CpfFormatterException` (extends `Exception`): `CpfFormatterInputLengthException`, `CpfFormatterOptionsHiddenRangeInvalidException`, `CpfFormatterOptionsForbiddenKeyCharacterException`.

## Contribution & Support

We welcome contributions! Please see our [Contributing Guidelines](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md) for details. If you find this project helpful, please consider:

- ⭐ Starring the repository
- 🤝 Contributing to the codebase
- 💡 [Suggesting new features](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reporting bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## License

This project is licensed under the MIT License — see the [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE) file for details.

## Changelog

See [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/CHANGELOG.md) for a list of changes and version history.

---

Made with ❤️ by [Lacus Solutions](https://github.com/LacusSolutions)
