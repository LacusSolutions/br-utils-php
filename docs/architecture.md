# Package architecture

The PHP packages under `packages/*` share an internal architecture covering package layers, archetypes, `src/` layouts, error handling, and dependency direction.

## Package conventions

All packages follow the **v2** conventions; the CPF v1 migration is complete.

| Layer | Packages | Namespace | Test runner |
|-------|----------|-----------|-------------|
| **Foundation** | `commons` | `Lacus\BrUtils\Commons\` | PHPUnit 10 |
| **CPF packages** | `cpf-*` | `Lacus\BrUtils\Cpf\` | Pest 3 |
| **CNPJ packages** | `cnpj-*` | `Lacus\BrUtils\Cnpj\` | Pest 3 |
| **Top aggregator** | `br-utils` | Class `Lacus\BrUtils` (namespace `Lacus`) | Pest 3 |

CPF and CNPJ packages mirror each other, with intentional divergences listed in [domain-parity](domain-parity.md). Use the matching package in the other domain as the reference when adding features.

## Package archetypes

| Archetype | Examples | Role |
|-----------|----------|------|
| **DV** (check digits) | `cpf-dv`, `cnpj-dv` | Main class only; no facade function |
| **Val** (validator) | `cpf-val`, `cnpj-val` | Main class + snake_case helper; CNPJ also has Options and enum |
| **Fmt** (formatter) | `cpf-fmt`, `cnpj-fmt` | Main class + snake_case helper + Options |
| **Gen** (generator) | `cpf-gen`, `cnpj-gen` | Main class + snake_case helper + Options; CNPJ also has enum |
| **Foundation** | `commons` | Named classes only; no aggregator |
| **Aggregator** | `cpf-utils`, `cnpj-utils` | Domain facade wrapping bundled leaf packages |
| **Top aggregator** | `br-utils` | Multi-domain facade exposing `$cpf` and `$cnpj` |

## Canonical `src/` layout

### DV

```
src/
  {Domain}CheckDigits.php      # Main class
  Exceptions/
    {Domain}CheckDigitsTypeError.php
    {Domain}CheckDigitsException.php
    ...
```

### Val / Fmt / Gen (v2)

```
src/
  {Domain}{Role}.php           # Main class  (e.g. CnpjFormatter)
  {Domain}{Role}Options.php    # Options value object (CNPJ Val; Fmt/Gen in both domains)
  {domain}-{role}.php          # snake_case helper + constants (Composer autoload "files")
  Exceptions/
    {Domain}{Role}TypeError.php
    {Domain}{Role}Exception.php
    {Domain}{Role}Input...Exception.php
    {Domain}{Role}Options...Exception.php
    ...
  Enums/                       # Gen/Val where the domain has configurable modes (CNPJ only)
    {Domain}Type.php
    {Domain}ValidationType.php
```

CPF is numeric-only: `cpf-val` has no options class and CPF Gen/Val have no enums.

### Foundation (`commons`)

```
src/
  HtmlUtils.php
  UrlUtils.php
  TypeDescriber.php
  SequenceGenerator.php
  SequenceType.php             # Enum
```

### Domain aggregators (`cpf-utils`, `cnpj-utils`)

```
src/
  {Domain}Utils.php            # Main facade class; delegates to bundled leaf packages
```

Leaf classes, options objects, exceptions, enums, and helpers are autoloaded from the aggregator's dependencies (`lacus/cpf-fmt`, `lacus/cpf-gen`, `lacus/cpf-val` or their CNPJ counterparts) under the shared domain namespace. Aggregators do not ship local subclasses or helper files.

### Top aggregator (`br-utils`)

```
src/
  BrUtils.php                  # namespace Lacus; exposes $cpf / $cnpj
```

`BrUtils` wraps `lacus/cpf-utils` and `lacus/cnpj-utils`; it has no local `Cpf/` or `Cnpj/` wrapper directories or helper files.

## snake_case helper pattern (Val / Fmt / Gen)

The snake_case helper file is autoloaded via Composer `"files"` and provides a stateless one-liner API:

```php
<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cnpj;

/**
 * The standard length of a CNPJ identifier (14 characters).
 */
const CNPJ_LENGTH = 14;

/**
 * Formats a CNPJ string using `CnpjFormatter`.
 *
 * @param string|list<string> $cnpjInput
 * @param ?CnpjFormatterOptions $options
 * ...named params...
 * @throws CnpjFormatterInputTypeError
 */
function cnpj_fmt(
    $cnpjInput,
    $options = null,
    // ...named params...
): string {
    return (new CnpjFormatter($options, /* named params */))->format($cnpjInput);
}
```

Helper parameters stay untyped with PHPDoc types so invalid inputs reach the class and throw the typed `*TypeError` / `*InputTypeError` instead of a native `TypeError`.

Rationale: the helper provides a stateless call-once API; the class provides a stateful configurable API. Both are first-class entry points.

## Error handling: throw vs `onFail`

| Error category | Handling |
|----------------|----------|
| **Type errors** (wrong PHP type passed) | Always `throw`; extend `*TypeError`, which extends `\TypeError` |
| **Formatter length failures** (right type, wrong sanitized length) | Call `onFail` with the original input and `*InputLengthException`; default returns `''` |
| **Generator option/business-rule failures** | `throw` a concrete `*Exception`, which extends `\Exception` |
| **Validation failures** (invalid identifier data) | Return `false` without throwing |

The `onFail` callback signature is `Closure(mixed $value, *FormatterException $exception): string`. The default implementation returns an empty string and never throws. Exception bases extend the native `\Exception` class and expose `getName()`.

## `Exceptions/` structure

Every v2 package that can fail exposes typed abstract base classes plus concrete subclasses:

```php
<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cnpj\Exceptions;

/**
 * Base error for all cnpj-fmt type-related errors.
 * Extends \TypeError.
 */
abstract class CnpjFormatterTypeError extends \TypeError
{
    public readonly mixed $actualInput;
    public readonly string $actualType;
    public readonly string $expectedType;

    // ...

    public function getName(): string
    {
        // short class name
    }
}

/**
 * Base exception for cnpj-fmt rule-related errors.
 * Extends \Exception.
 */
abstract class CnpjFormatterException extends \Exception
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }

    public function getName(): string
    {
        // short class name
    }
}
```

Each concrete subclass covers one specific failure (input type, input length, options type, options value, etc.). Do not collapse multiple failure cases into one exception class.

## Options class pattern (Fmt / Gen / Val)

```php
class CnpjFormatterOptions
{
    public const CNPJ_LENGTH = 14;
    public const DEFAULT_HIDDEN = false;
    public const DEFAULT_HIDDEN_START = 5;
    public const DEFAULT_HIDDEN_END = 13;
    // ...

    private array $options = [];

    public function __construct(
        $hidden = null,
        // named params...
        ?array $overrides = [],
    ) {
        // validate types -> throw *TypeError
        // validate values -> throw *Exception
    }

    public function __get(string $name): mixed { /* ... */ }

    public function __set(string $name, mixed $value): void { /* ... */ }

    public function getAll(): array { /* shallow snapshot */ }

    public function set(/* named params */): self { /* ... */ }
}
```

Defaults live as `public const` class constants. The constructor accepts named parameters (untyped, documented with PHPDoc) plus an `overrides` list merging arrays and/or other options instances in order, and validates types and values as it sets them. Options are exposed as magic properties via `__get` / `__set` and documented with `@property` (not public properties). `getAll()` returns a snapshot array; `set()` updates multiple fields and returns `$this`. Formatter and generator `getOptions()` methods return the internal options instance by reference.

## Dependency direction

```
commons → {cpf,cnpj}-dv → {cpf,cnpj}-{fmt,gen,val} → {cpf,cnpj}-utils → br-utils
```

Upstream packages must not import downstream ones. `commons` (`lacus/br-utils-commons`) is a leaf with no internal deps. To inspect the live graph from `composer.json` declarations, run `php run deps` (see [dependencies](dependencies.md#inspecting-internal-dependencies)).

## Reference packages

| Archetype | Canonical package | Key files |
|-----------|------------------|-----------|
| DV | `cnpj-dv` | `src/CnpjCheckDigits.php`, `src/Exceptions/` |
| Fmt | `cnpj-fmt` | `src/CnpjFormatter.php`, `src/CnpjFormatterOptions.php`, `src/cnpj-fmt.php` |
| Val | `cnpj-val` | `src/CnpjValidator.php`, `src/CnpjValidatorOptions.php`, `src/Enums/` |
| Gen | `cnpj-gen` | `src/CnpjGenerator.php`, `src/CnpjGeneratorOptions.php`, `src/Enums/` |
| Foundation | `commons` | `src/HtmlUtils.php`, `src/TypeDescriber.php` |
| Domain aggregator | `cnpj-utils`, `cpf-utils` | `src/CnpjUtils.php`, `src/CpfUtils.php` |
| Top aggregator | `br-utils` | `src/BrUtils.php` |
