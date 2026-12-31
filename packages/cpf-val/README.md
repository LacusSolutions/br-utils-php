![cpf-val for PHP](https://br-utils.vercel.app/img/cover_cpf-val.jpg)

[![Packagist Version](https://img.shields.io/packagist/v/lacus/cpf-val)](https://packagist.org/packages/lacus/cpf-val)
[![Packagist Downloads](https://img.shields.io/packagist/dm/lacus/cpf-val)](https://packagist.org/packages/lacus/cpf-val)
[![PHP Version](https://img.shields.io/packagist/php-v/lacus/cpf-val)](https://www.php.net/)
[![Test Status](https://img.shields.io/github/actions/workflow/status/LacusSolutions/br-utils-php/ci.yml?label=ci/cd)](https://github.com/LacusSolutions/br-utils-php/actions)
[![Last Update Date](https://img.shields.io/github/last-commit/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php)
[![Project License](https://img.shields.io/github/license/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE)

> 🌎 [Acessar documentação em português](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.pt.md)

A PHP utility to validate CPF (Brazilian Individual's Taxpayer ID) values.

## PHP Support

| ![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white) | ![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white) | ![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white) | ![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white) |
| --- | --- | --- | --- |
| Passing ✔ | Passing ✔ | Passing ✔ | Passing ✔ |

## Features

- ✅ **Fixed 11-digit CPF**: Validates the standard 11-digit Brazilian CPF through the official modulo-11 algorithm
- ✅ **Flexible input**: Accepts `string` or `list<string>`; array elements are concatenated in order
- ✅ **Format agnostic**: Strips every non-digit character before validation
- ✅ **Repeated-digit rejection**: All-identical-digit CPFs (e.g. `111.111.111-11`, `00000000000`) are rejected
- ✅ **Typed input validation**: Dedicated `TypeError` subclass for invalid input type
- ✅ **Minimal dependencies**: [`lacus/cpf-dv`](https://packagist.org/packages/lacus/cpf-dv) for check-digit calculation and [`lacus/br-utils-commons`](https://packagist.org/packages/lacus/br-utils-commons) for type descriptions in error messages
- ✅ **Dual API style**: Object-oriented (`CpfValidator`) and functional (`cpf_val()`)

## Installation

```bash
# using Composer
$ composer require lacus/cpf-val
```

## Import

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

use function Lacus\BrUtils\Cpf\cpf_val;
```

## Quick start

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

$validator = new CpfValidator();

$validator->isValid('12345678909');      // true
$validator->isValid('123.456.789-09');   // true
$validator->isValid('12345678910');      // false (invalid check digits)
$validator->isValid('00000000000');      // false (repeated digits)
```

Functional helper:

```php
cpf_val('11144477735');      // true
cpf_val('111.444.777-35');   // true
cpf_val('11144477736');      // false
```

## Usage

The main entry points are the class `CpfValidator` and the helper `cpf_val()`.

### `CpfValidator`

- **`__construct`**: Takes no arguments. CPF validation has no configuration options.
- **`isValid`**: `isValid(string|list<string> $cpfInput): bool`

  Input is normalized to a string (arrays of strings are concatenated). Every non-digit character is then stripped. Returns `true` when the sanitized input has exactly **11** digits, its base is not an all-identical-digit sequence, and the check digits match (`CpfCheckDigits` from **`lacus/cpf-dv`**). Otherwise returns `false` without throwing.

  If the input is not a `string` or a `list` of strings, **`CpfValidatorInputTypeError`** is thrown.

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

$validator = new CpfValidator();

$validator->isValid('123.456.789-09');             // true
$validator->isValid('12345678909');                // true
$validator->isValid(['123', '456', '789', '09']);  // true
$validator->isValid('12345678910');                // false (invalid check digits)
$validator->isValid('11111111111');                // false (repeated digits)
```

### Functional helper

`cpf_val()` runs the validation on a shared `CpfValidator` instance. Use the function with a single input argument:

```php
cpf_val('11144477735');      // true
cpf_val('111.444.777-35');   // true
cpf_val('11144477736');      // false
cpf_val(['111', '444', '777', '35']);  // true
```

### Input formats

**String:** Plain digits or a formatted CPF (e.g. `123.456.789-09`, `499.784.420-90`, `011_258_960_00`). Non-digit characters are stripped before validation; the result must be exactly 11 digits.

**Array of strings:** Each element must be a string; values are concatenated (e.g. per digit, grouped segments, or mixed with punctuation). Non-string elements throw **`CpfValidatorInputTypeError`**.

```php
<?php

use function Lacus\BrUtils\Cpf\cpf_val;

cpf_val(['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '9']);  // true
cpf_val(['123.456', '789-09']);  // true
```

### Validation rules

- Non-digit characters are stripped from the input before validation.
- The sanitized CPF must have exactly 11 digits (`CpfValidator::CPF_LENGTH`).
- All-identical-digit bases such as `00000000000` and `11111111111` are rejected.
- Both check digits are validated through the official modulo-11 algorithm.

Invalid CPF data (wrong length, repeated digits, or mismatched check digits) returns **`false`**; validation failures do not throw.

### Errors & exceptions

This package uses **TypeError** for invalid input types. Validation failures return `false`.

- **Wrong input type** (not `string` or `list<string>`): **`CpfValidatorInputTypeError`** — extends **`CpfValidatorTypeError`** (extends PHP `TypeError`).
- **`CpfValidatorException`**: base for non-type (business) errors; currently has no concrete subclass in this package.

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorTypeError;

try {
    (new CpfValidator())->isValid(12345678909);
} catch (CpfValidatorInputTypeError $e) {
    echo $e->getMessage();
}

try {
    (new CpfValidator())->isValid(null);
} catch (CpfValidatorTypeError $e) {
    echo $e->getMessage();
}
```

### Other available resources

- **`CpfValidator::CPF_LENGTH`**: `11` — standard CPF length after sanitization, exposed as a class constant.

## API

- **`CpfValidator`**: Class to validate CPF (no options); accepts `string|list<string>` in `isValid()`.
- **`cpf_val()`**: Convenience wrapper for one-shot usage.
- **`CpfValidator::CPF_LENGTH`**: `11` — standard CPF length after sanitization.
- **Exceptions**: `CpfValidatorTypeError`, `CpfValidatorInputTypeError`, `CpfValidatorException`.

## Contribution & Support

We welcome contributions! Please see our [Contributing Guidelines](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md) for details. If you find this project helpful, please consider:

- ⭐ Starring the repository
- 🤝 Contributing to the codebase
- 💡 [Suggesting new features](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reporting bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## License

This project is licensed under the MIT License — see the [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE) file for details.

## Changelog

See [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/CHANGELOG.md) for a list of changes and version history.

---

Made with ❤️ by [Lacus Solutions](https://github.com/LacusSolutions)
