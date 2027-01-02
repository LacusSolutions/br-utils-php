![cpf-gen for PHP](https://br-utils.vercel.app/img/cover_cpf-gen.jpg)

[![Packagist Version](https://img.shields.io/packagist/v/lacus/cpf-gen)](https://packagist.org/packages/lacus/cpf-gen)
[![Packagist Downloads](https://img.shields.io/packagist/dm/lacus/cpf-gen)](https://packagist.org/packages/lacus/cpf-gen)
[![PHP Version](https://img.shields.io/packagist/php-v/lacus/cpf-gen)](https://www.php.net/)
[![Test Status](https://img.shields.io/github/actions/workflow/status/LacusSolutions/br-utils-php/ci.yml?label=ci/cd)](https://github.com/LacusSolutions/br-utils-php/actions)
[![Last Update Date](https://img.shields.io/github/last-commit/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php)
[![Project License](https://img.shields.io/github/license/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE)

> 🌎 [Acessar documentação em português](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.pt.md)

A PHP utility to generate valid CPF (Brazilian Individual's Taxpayer ID).

## PHP Support

| ![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white) | ![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white) | ![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white) | ![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white) |
| --- | --- | --- | --- |
| Passing ✔ | Passing ✔ | Passing ✔ | Passing ✔ |

## Features

- ✅ **Numeric CPF generation**: Generates 11-digit CPF values with numeric check digits
- ✅ **Flexible options API**: Use named arguments or a `CpfGeneratorOptions` instance
- ✅ **Configurable base prefix**: Provide up to 9 digits and generate only missing positions
- ✅ **Format output toggle**: Return compact (`11` chars) or formatted (`14` chars) output
- ✅ **Per-call override model**: Instance defaults can be overridden for one `generate()` call only
- ✅ **Typed option validation**: Dedicated `TypeError`/`Exception` subclasses for invalid option usage
- ✅ **Dual API style**: Object-oriented (`CpfGenerator`) and functional (`cpf_gen()`)
- ✅ **Minimal dependencies**: Uses internal `lacus/br-utils-commons` and `lacus/cpf-dv` packages only

## Installation

```bash
# using Composer
$ composer require lacus/cpf-gen
```

## Import

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;

use function Lacus\BrUtils\Cpf\cpf_gen;
```

## Quick start

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;

$generator = new CpfGenerator();

$generator->generate();                // e.g. "47844241055"
$generator->generate(format: true);    // e.g. "478.442.410-55"
```

## Usage

The main entry points are the class `CpfGenerator`, the options object `CpfGeneratorOptions`, and the helper `cpf_gen()`.

### `CpfGenerator`

- **`__construct`**: `new CpfGenerator(?CpfGeneratorOptions $options = null, $format = null, $prefix = null)`

  If `$options` is a `CpfGeneratorOptions` instance, that same instance is stored internally (mutations later affect future `generate()` calls with no per-call override). Otherwise, a new options object is built from named values.

- **`getOptions()`**: Returns the internal `CpfGeneratorOptions` instance.
- **`generate`**: `generate(?CpfGeneratorOptions $options = null, $format = null, $prefix = null): string`

  Per-call options are merged over instance defaults only for that call. Returned value is:

  - `11` characters when `format = false` (default)
  - `14` characters with separators when `format = true` (`000.000.000-00`)

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;

$generator = new CpfGenerator();

$generator->generate();                                  // e.g. "47844241055"
$generator->generate(format: true);                      // e.g. "478.442.410-55"
$generator->generate(prefix: '123456789');               // e.g. "12345678909"
$generator->generate(prefix: '123456789', format: true); // e.g. "123.456.789-09"
```

Default options on the instance; per-call overrides:

```php
$generator = new CpfGenerator(format: true);

$generator->generate();                // formatted CPF
$generator->generate(format: false);   // this call only: unformatted
$generator->generate();                // formatted again (instance defaults preserved)
```

### `CpfGeneratorOptions`

`CpfGeneratorOptions` encapsulates generator configuration (`format`, `prefix`), supports magic property access (`__get`/`__set`), and can merge layered values through `overrides`.

- **Constructor**: `new CpfGeneratorOptions($format = null, $prefix = null, ?array $overrides = [])`
  - `overrides` accepts a list of arrays and/or other `CpfGeneratorOptions` instances
  - merge order is left to right (last override wins)
- **`set(...)`**: Updates one or more option values and returns `$this`
- **`getAll()`**: Returns a shallow snapshot array (`format`, `prefix`)

### Generation options

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `format` | `?bool` | `false` | When `true`, returns formatted CPF (`000.000.000-00`); otherwise returns compact 11-character output. PHP boolean coercion applies: the nonempty string `'false'` enables formatting; pass the boolean `false` for compact output |
| `prefix` | `?string` | `''` | Base seed for generation. Non-numeric chars are stripped first, then only the first 9 sanitized digits are used; any extra sanitized digits are ignored |

`prefix` validation rules:

- a 9-digit all-zeros base ID (`000000000`) is rejected
- 9 repeated numeric digits are rejected (e.g. `111111111`)

### Functional helper

`cpf_gen()` is a convenience wrapper:

- Builds a new `CpfGenerator` with the same constructor arguments
- Calls `generate()` once

```php
$cpf = cpf_gen();               // e.g. "47844241055"
$cpf = cpf_gen(format: true);   // e.g. "478.442.410-55"
$cpf = cpf_gen(prefix: '123456789');
```

### Errors & exceptions

This package uses **TypeError vs Exception** semantics:

- **Type errors** indicate wrong API/option types
- **Exceptions** indicate invalid option values or business-rule violations

Relevant classes:

- `CpfGeneratorTypeError` (abstract, extends PHP `TypeError`)
- `CpfGeneratorOptionsTypeError`
- `CpfGeneratorException` (abstract, extends `Exception`)
- `CpfGeneratorOptionPrefixInvalidException`

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;

try {
    $generator = new CpfGenerator(prefix: '000000000');
    $generator->generate();
} catch (CpfGeneratorOptionPrefixInvalidException $e) {
    echo $e->getMessage();
}

try {
    new CpfGenerator(prefix: 123);
} catch (CpfGeneratorOptionsTypeError $e) {
    echo $e->getMessage();
}
```

## API

- **`CpfGenerator`**: Generates CPF values with optional default options and per-call overrides
- **`CpfGeneratorOptions`**: Options value object for `CpfGenerator`
- **`cpf_gen()`**: Convenience wrapper for one-shot usage
- **`CpfGeneratorOptions::CPF_LENGTH`**: `11`
- **`CpfGeneratorOptions::CPF_PREFIX_MAX_LENGTH`**: `9`
- **`CpfGeneratorOptions::DEFAULT_FORMAT`**: `false` — default `format` value
- **`CpfGeneratorOptions::DEFAULT_PREFIX`**: `''` — default `prefix` value
- **Exceptions**: `CpfGeneratorTypeError`, `CpfGeneratorException`, `CpfGeneratorOptionsTypeError`, `CpfGeneratorOptionPrefixInvalidException`

## Contribution & Support

We welcome contributions! Please see our [Contributing Guidelines](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md) for details. If you find this project helpful, please consider:

- ⭐ Starring the repository
- 🤝 Contributing to the codebase
- 💡 [Suggesting new features](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reporting bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## License

This project is licensed under the MIT License — see the [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE) file for details.

## Changelog

See [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/CHANGELOG.md) for a list of changes and version history.

---

Made with ❤️ by [Lacus Solutions](https://github.com/LacusSolutions)
