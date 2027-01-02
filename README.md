![cpf-utils for PHP](https://br-utils.vercel.app/img/cover_cpf-utils.jpg)

[![Packagist Version](https://img.shields.io/packagist/v/lacus/cpf-utils)](https://packagist.org/packages/lacus/cpf-utils)
[![Packagist Downloads](https://img.shields.io/packagist/dm/lacus/cpf-utils)](https://packagist.org/packages/lacus/cpf-utils)
[![PHP Version](https://img.shields.io/packagist/php-v/lacus/cpf-utils)](https://www.php.net/)
[![Test Status](https://img.shields.io/github/actions/workflow/status/LacusSolutions/br-utils-php/ci.yml?label=ci/cd)](https://github.com/LacusSolutions/br-utils-php/actions)
[![Last Update Date](https://img.shields.io/github/last-commit/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php)
[![Project License](https://img.shields.io/github/license/LacusSolutions/br-utils-php)](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE)

> 🌎 [Acessar documentação em português](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-utils/README.pt.md)

A PHP utility to format, generate, and validate CPF (Brazilian Individual Taxpayer Registry) values. It provides a wrapper class to [`lacus/cpf-fmt`](https://packagist.org/packages/lacus/cpf-fmt), [`lacus/cpf-gen`](https://packagist.org/packages/lacus/cpf-gen), and [`lacus/cpf-val`](https://packagist.org/packages/lacus/cpf-val) alongside the resources provided by these packages.

## PHP Support

| ![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white) | ![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white) | ![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white) | ![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white) |
| --- | --- | --- | --- |
| Passing ✔ | Passing ✔ | Passing ✔ | Passing ✔ |

## Features

- ✅ **Unified API**: One `CpfUtils` class for formatting, generation, and validation
- ✅ **Bundled components**: All formatter, generator, and validator classes, options objects, and helpers from the co-related packages are available under `Lacus\BrUtils\Cpf\`
- ✅ **Numeric CPF**: Full support for the standard 11-digit numeric CPF
- ✅ **Flexible input**: `format()` and `isValid()` accept `string` or `list<string>`
- ✅ **Configurable defaults**: Set formatter and generator options on the instance
- ✅ **Per-call overrides**: Override any component option for a single method call
- ✅ **Dual API style**: Unified façade (`CpfUtils`) or standalone components (`CpfFormatter`, `CpfGenerator`, `CpfValidator`) and functional helpers (`cpf_fmt()`, `cpf_gen()`, `cpf_val()`)
- ✅ **Typed error handling**: Dedicated `TypeError` / `Exception` hierarchies from bundled packages

## Installation

```bash
# using Composer
$ composer require lacus/cpf-utils
```

This installs **`lacus/cpf-utils`** together with [`lacus/cpf-fmt`](https://packagist.org/packages/lacus/cpf-fmt), [`lacus/cpf-gen`](https://packagist.org/packages/lacus/cpf-gen), and [`lacus/cpf-val`](https://packagist.org/packages/lacus/cpf-val). You do **not** need separate `composer require` calls for the component packages when using **`lacus/cpf-utils`**.

## Import

Pick the API that fits your use case. All symbols below share the namespace **`Lacus\BrUtils\Cpf\`** and are available after installing **`lacus/cpf-utils`**.

**Unified façade:**

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;
```

**Standalone components (object-oriented):**

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Lacus\BrUtils\Cpf\CpfValidator;
```

**Functional helpers** (autoloaded from the bundled component packages):

```php
<?php

use function Lacus\BrUtils\Cpf\cpf_fmt;
use function Lacus\BrUtils\Cpf\cpf_gen;
use function Lacus\BrUtils\Cpf\cpf_val;
```

## Quick start

**With `CpfUtils` (all-in-one):**

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;

$utils = new CpfUtils();
$cpf = '11144477735';

$utils->format($cpf);    // '111.444.777-35'
$utils->isValid($cpf);   // true
$utils->generate();      // e.g. '47844241055'
```

**With standalone components:**

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfValidator;

$cpf = '11144477735';

(new CpfFormatter())->format($cpf);   // '111.444.777-35'
(new CpfValidator())->isValid($cpf);  // true
(new CpfGenerator())->generate();     // e.g. '47844241055'
```

**With functional helpers:**

```php
<?php

use function Lacus\BrUtils\Cpf\cpf_fmt;
use function Lacus\BrUtils\Cpf\cpf_gen;
use function Lacus\BrUtils\Cpf\cpf_val;

$cpf = '11144477735';

cpf_fmt($cpf);   // '111.444.777-35'
cpf_val($cpf);   // true
cpf_gen();       // e.g. '47844241055'
```

## Usage

You can work in three equivalent ways:

1. **`CpfUtils`**: single instance with shared defaults across format, generate, and validate.
2. **Component classes**: `CpfFormatter`, `CpfGenerator`, and `CpfValidator` directly (same classes used internally by `CpfUtils`).
3. **Functional helpers**: `cpf_fmt()`, `cpf_gen()`, and `cpf_val()` for one-off calls without managing instances.

All three approaches expose the same options and behavior. For full option tables and component-specific details, see the README of each [bundled package](#bundled-packages).

### `CpfUtils`

- **`__construct`**: `new CpfUtils($formatter = [], $generator = [])`

  Each argument may be an options array (spread into the component’s `*Options` constructor), a `CpfFormatterOptions` / `CpfGeneratorOptions` instance (stored by reference, so mutating it later affects subsequent calls with no per-call override), or omitted for defaults. Validation has no configuration options in CPF, so the internal validator always uses defaults.

  Example: `new CpfUtils(formatter: ['hidden' => true], generator: ['format' => true])`.

- **`format`**: `format(string|list<string> $cpfInput, ?CpfFormatterOptions $options = null, …named formatter options…): string`

  Delegates to `CpfFormatter::format()`. Per-call options are merged over instance defaults for that call only. The `$options` argument may be a `CpfFormatterOptions` instance or an associative array, and takes precedence over named parameters when both are set.

- **`generate`**: `generate(?CpfGeneratorOptions $options = null, $format = null, $prefix = null): string`

  Delegates to `CpfGenerator::generate()`. Per-call options are merged over instance defaults for that call only.

- **`isValid`**: `isValid(string|list<string> $cpfInput): bool`

  Delegates to `CpfValidator::isValid()`. CPF validation has no options.

- **`getFormatter()`**, **`getGenerator()`**, **`getValidator()`**: Return the internal component instances for direct use.

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;

$utils = new CpfUtils();

$utils->format('11144477735');                           // '111.444.777-35'
$utils->format('11144477735', hidden: true);             // '111.***.***-**'
$utils->isValid('111.444.777-35');                       // true
$utils->isValid('111.444.777-36');                       // false
$utils->generate(format: true);                          // e.g. '478.442.410-55'
$utils->generate(prefix: '123456789');                   // '12345678909'
```

### Instance defaults and per-call overrides

```php
$utils = new CpfUtils(
    formatter: ['hidden' => true, 'hiddenKey' => '#'],
    generator: ['format' => true],
);

$cpf = '11144477735';

$utils->format($cpf);                 // masked (instance formatter defaults)
$utils->format($cpf, hidden: false);  // this call only: unmasked
$utils->generate(format: false);      // this call only: compact output
```

### Formatting (`format`)

Supports the same options as [`lacus/cpf-fmt`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.md). Pass them to the `CpfUtils` constructor (`formatter` argument), per `format()` call, or via `CpfFormatter` / `cpf_fmt()`.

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
| `onFail` | `?\Closure` | see below | `Closure(mixed $value, CpfFormatterException $e): string` used when sanitized length ≠ 11 |

Default **`onFail`** returns an empty string. The exception passed for length failures is **`CpfFormatterInputLengthException`**. Invalid length does **not** throw from `format()`; wrong input types throw **`CpfFormatterInputTypeError`**.

```php
$cpf = '11144477735';

$utils->format($cpf);                                            // '111.444.777-35'
$utils->format($cpf, hidden: true, hiddenKey: '#');              // '111.###.###-##'
$utils->format($cpf, dotKey: '', dashKey: '_');                  // '111444777_35'
$utils->format($cpf, dotKey: ' ', encode: true);                 // '111%20444%20777-35'
```

### Generation (`generate`)

Supports the same options as [`lacus/cpf-gen`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.md). Pass them to the `CpfUtils` constructor (`generator` argument), per `generate()` call, or via `CpfGenerator` / `cpf_gen()`.

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `format` | `?bool` | `false` | When `true`, returns formatted CPF (`000.000.000-00`); otherwise returns compact 11-character output. PHP boolean coercion applies: the nonempty string `'false'` enables formatting; pass the boolean `false` for compact output |
| `prefix` | `?string` | `''` | Base seed for generation. Non-numeric chars are stripped first, then only the first 9 sanitized digits are used; extra sanitized digits are ignored |

`prefix` validation rules:

- a 9-digit all-zeros base ID (`000000000`) is rejected
- 9 repeated numeric digits are rejected (e.g. `111111111`)

```php
$utils->generate();                                  // e.g. '47844241055'
$utils->generate(format: true);                      // e.g. '478.442.410-55'
$utils->generate(prefix: '123456789');               // '12345678909'
$utils->generate(prefix: '123456789', format: true); // '123.456.789-09'
```

### Validation (`isValid`)

Supports the same behavior as [`lacus/cpf-val`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.md). CPF validation has no configurable options; pass the input to `isValid()` or use `CpfValidator` / `cpf_val()`.

Validation strips non-digit characters, requires exactly 11 digits, rejects repeated-digit sequences (e.g. `11111111111`), and checks both check digits through `lacus/cpf-dv`. Invalid CPF data returns `false` without throwing. Wrong input types throw `CpfValidatorInputTypeError`.

```php
$utils = new CpfUtils();

$utils->isValid('11144477735');                // true
$utils->isValid('111.444.777-35');             // true
$utils->isValid(['111', '444', '777', '35']);  // true
$utils->isValid('11144477736');                // false (invalid check digits)
$utils->isValid('11111111111');                // false (repeated digits)
$utils->isValid('123');                        // false (wrong length)
```

### Bundled components (standalone)

Install **`lacus/cpf-utils`** once; import and use any resource from the co-related packages without requiring them separately.

#### `CpfFormatter` and `cpf_fmt()`

Same API as [`lacus/cpf-fmt`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.md).

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;

use function Lacus\BrUtils\Cpf\cpf_fmt;

$cpf = '11144477735';

$formatter = new CpfFormatter(hidden: true);
$formatter->format($cpf);                     // masked with instance defaults
$formatter->format($cpf, hidden: false);      // per-call override

cpf_fmt($cpf);                                // '111.444.777-35'
cpf_fmt($cpf, hidden: true, hiddenKey: '#');  // '111.###.###-##'
```

#### `CpfGenerator` and `cpf_gen()`

Same API as [`lacus/cpf-gen`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.md).

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;

use function Lacus\BrUtils\Cpf\cpf_gen;

$generator = new CpfGenerator(format: true);

$generator->generate();                       // formatted CPF
$generator->generate(format: false);          // per-call: compact output

cpf_gen();                                    // e.g. '47844241055'
cpf_gen(format: true);                        // e.g. '478.442.410-55'
cpf_gen(prefix: '123456789');                 // '12345678909'
```

#### `CpfValidator` and `cpf_val()`

Same API as [`lacus/cpf-val`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.md).

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

use function Lacus\BrUtils\Cpf\cpf_val;

$validator = new CpfValidator();

$validator->isValid('111.444.777-35');        // true
$validator->isValid('11144477736');           // false

cpf_val('11144477735');                       // true
cpf_val('11144477736');                       // false
```

#### Mixing styles

Use `CpfUtils` where a shared configuration helps, and standalone components elsewhere. They are the same underlying classes:

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfUtils;

use function Lacus\BrUtils\Cpf\cpf_val;

$utils = new CpfUtils(formatter: ['hidden' => true]);

// Via façade
$utils->format('11144477735');

// Via component returned by the façade (same formatter instance)
$utils->getFormatter()->format('11144477735', hidden: false);

// Via a separate component instance
(new CpfFormatter())->format('11144477735');

// Via functional helper
cpf_val('111.444.777-35');
```

### Accessing components from `CpfUtils`

```php
$utils = new CpfUtils();

$formatter = $utils->getFormatter();
$generator = $utils->getGenerator();
$validator = $utils->getValidator();

$formatter->format('11144477735', hidden: true);
$generator->generate(format: true);
$validator->isValid('11144477735');
```

Use **`getFormatter()`**, **`getGenerator()`**, and **`getValidator()`** when you already have a `CpfUtils` instance and want the configured component without creating a new one. The returned instances share the same options you passed to the `CpfUtils` constructor.

### Errors & exceptions

`CpfUtils` does not define its own exception types; it propagates errors from the bundled packages:

- **Formatting**: `CpfFormatterInputTypeError`, `CpfFormatterOptionsTypeError`, `CpfFormatterOptionsHiddenRangeInvalidException`, `CpfFormatterOptionsForbiddenKeyCharacterException`, and related classes.
- **Generation**: `CpfGeneratorOptionsTypeError`, `CpfGeneratorOptionPrefixInvalidException`, and related classes.
- **Validation**: `CpfValidatorInputTypeError` and related classes.

Invalid option types are **`TypeError`** subclasses; invalid option values are **`Exception`** subclasses. Validation failure returns `false`; formatting length failure is handled by **`onFail`**.

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;

try {
    (new CpfUtils())->format(12345);
} catch (CpfFormatterInputTypeError $e) {
    echo $e->getMessage();
}

try {
    (new CpfUtils())->isValid(11144477735);
} catch (CpfValidatorInputTypeError $e) {
    echo $e->getMessage();
}
```

### Bundled packages

| Package | Main resources | README |
|---------|----------------|--------|
| [`lacus/cpf-fmt`](https://packagist.org/packages/lacus/cpf-fmt) | `CpfFormatter`, `CpfFormatterOptions`, `cpf_fmt()` | [docs](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.md) |
| [`lacus/cpf-gen`](https://packagist.org/packages/lacus/cpf-gen) | `CpfGenerator`, `CpfGeneratorOptions`, `cpf_gen()` | [docs](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.md) |
| [`lacus/cpf-val`](https://packagist.org/packages/lacus/cpf-val) | `CpfValidator`, `cpf_val()` | [docs](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.md) |

All of the above are pulled in as dependencies of **`lacus/cpf-utils`** and share the namespace **`Lacus\BrUtils\Cpf\`**. For exhaustive option tables, exception lists, and edge-case behavior, see each package README.

## API

- **`CpfUtils`**: Unified façade class for CPF formatting, generation, and validation. Constructor accepts formatter and generator options (arrays or options objects); methods: `format()`, `generate()`, `isValid()`, `getFormatter()`, `getGenerator()`, `getValidator()`.
- **`CpfFormatter`**, **`CpfFormatterOptions`**, **`cpf_fmt()`**: Formatting resources from the bundled `lacus/cpf-fmt` package.
- **`CpfGenerator`**, **`CpfGeneratorOptions`**, **`cpf_gen()`**: Generation resources from the bundled `lacus/cpf-gen` package.
- **`CpfValidator`**, **`cpf_val()`**: Validation resources from the bundled `lacus/cpf-val` package.
- **Exceptions**:
  - `CpfFormatterTypeError` (extends `TypeError`): `CpfFormatterInputTypeError`, `CpfFormatterOptionsTypeError`.
  - `CpfFormatterException` (extends `Exception`): `CpfFormatterInputLengthException`, `CpfFormatterOptionsHiddenRangeInvalidException`, `CpfFormatterOptionsForbiddenKeyCharacterException`.
  - `CpfGeneratorTypeError` (extends `TypeError`): `CpfGeneratorOptionsTypeError`.
  - `CpfGeneratorException` (extends `Exception`): `CpfGeneratorOptionPrefixInvalidException`.
  - `CpfValidatorTypeError` (extends `TypeError`): `CpfValidatorInputTypeError`.
  - `CpfValidatorException` (extends `Exception`).

## Contribution & Support

We welcome contributions! Please see our [Contributing Guidelines](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md) for details. If you find this project helpful, please consider:

- ⭐ Starring the repository
- 🤝 Contributing to the codebase
- 💡 [Suggesting new features](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reporting bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## License

This project is licensed under the MIT License — see the [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE) file for details.

## Changelog

See [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-utils/CHANGELOG.md) for a list of changes and version history.

---

Made with ❤️ by [Lacus Solutions](https://github.com/LacusSolutions)
