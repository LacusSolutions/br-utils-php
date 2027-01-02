---
id: aggregator-package
title: Aggregator package implementation
scope: packages/cpf-utils/src/, packages/cnpj-utils/src/, packages/br-utils/src/
triggers:
  - implementing or changing an aggregator package
  - adding a method or option to CpfUtils, CnpjUtils, or BrUtils
  - reviewing aggregator src/ structure
  - updating cpf-utils, cnpj-utils, or br-utils after a sub-package API change
---

# aggregator-package

Implement and maintain the three aggregator packages (`cpf-utils`, `cnpj-utils`, `br-utils`) that bundle sub-packages into a unified API. All paths are relative to the repo root.

## Repository constraints

- Aggregator packages are **thin facades**: they delegate to bundled sub-package instances and add no new business logic.
- Aggregator packages depend on bundled packages through published Packagist constraints; sub-packages must not depend on aggregators. Current edges:
  - `cpf-utils` → `lacus/cpf-fmt` `~2.0.0`, `lacus/cpf-gen` `~2.0.0`, `lacus/cpf-val` `~2.0.0`
  - `cnpj-utils` → `lacus/cnpj-fmt` `~3.0.0`, `lacus/cnpj-gen` `~3.0.0`, `lacus/cnpj-val` `~3.0.0`
  - `br-utils` → `lacus/cpf-utils` `~2.0.0`, `lacus/cnpj-utils` `~3.0.0`
  After changing aggregator `"require"` constraints, confirm the graph with `php run deps` (see [`docs/dependencies.md`](../docs/dependencies.md#inspecting-internal-dependencies)).
- Leaf classes, options objects, exceptions, enums, and snake_case helpers live in the bundled leaf packages and share the domain namespace (`Lacus\BrUtils\Cpf\`, `Lacus\BrUtils\Cnpj\`). Aggregators do not define local subclasses, wrapper classes, or helper files.
- Tests in aggregator packages import bundled leaf classes from their `vendor/` sub-packages (installed per-package) and the facade from the package `src/`.

## Package map

| Package | Facade namespace | `src/` layout | Bundled resources |
|---------|------------------|---------------|-------------------|
| `cpf-utils` | `Lacus\BrUtils\Cpf\` | `src/CpfUtils.php` | `lacus/cpf-fmt`, `lacus/cpf-gen`, `lacus/cpf-val` |
| `cnpj-utils` | `Lacus\BrUtils\Cnpj\` | `src/CnpjUtils.php` | `lacus/cnpj-fmt`, `lacus/cnpj-gen`, `lacus/cnpj-val` |
| `br-utils` | `Lacus\BrUtils` | `src/BrUtils.php` | `lacus/cpf-utils`, `lacus/cnpj-utils` |

No `{domain}-utils.php` helper file is shipped by aggregator packages. Helpers such as `cpf_fmt()`, `cpf_gen()`, `cpf_val()`, `cnpj_fmt()`, `cnpj_gen()`, and `cnpj_val()` are autoloaded from the bundled leaf packages, and `CpfUtils` / `CnpjUtils` delegate to leaf classes from the same namespace.

## `src/` layout

### Domain aggregators (`cpf-utils`, `cnpj-utils`)

```
src/
  CpfUtils.php       # Facade delegating to CpfFormatter, CpfGenerator, CpfValidator
  CnpjUtils.php      # Facade delegating to CnpjFormatter, CnpjGenerator, CnpjValidator
```

`CpfUtils` and `CnpjUtils` reference leaf classes from the shared domain namespace. CPF has no validator options, so `CpfUtils` configures only formatter and generator; `CnpjUtils` also accepts validator options.

```php
namespace Lacus\BrUtils\Cnpj;

class CnpjUtils
{
    private CnpjFormatter $formatter;
    private CnpjGenerator $generator;
    private CnpjValidator $validator;

    public function __construct(
        CnpjFormatterOptions|array $formatter = [],
        CnpjGeneratorOptions|array $generator = [],
        CnpjValidatorOptions|array $validator = [],
    ) {
        $formatterOptions = $formatter instanceof CnpjFormatterOptions
            ? $formatter
            : new CnpjFormatterOptions(...$formatter);
        $this->formatter = new CnpjFormatter($formatterOptions);
        // ...same for generator and validator
    }
}
```

`CpfUtils` follows the same pattern with `CpfFormatterOptions|array $formatter = []` and `CpfGeneratorOptions|array $generator = []`; its validator is always a default `CpfValidator`.

### Top aggregator (`br-utils`)

```
src/
  BrUtils.php        # namespace Lacus; class BrUtils exposes $cpf / $cnpj
```

`BrUtils` accepts a pre-built `CpfUtils` / `CnpjUtils` instance or a configuration array spread into the domain utils constructor, and exposes `$brUtils->cpf` / `$brUtils->cnpj` via `__get`, alongside `getCpfUtils()` / `getCnpjUtils()`. There are no `src/Cpf/` or `src/Cnpj/` wrapper directories or helper files.

## Constructor pattern (v2)

The domain aggregator constructor accepts component `*Options` instances or associative arrays for each configurable component:

```php
public function __construct(
    CnpjFormatterOptions|array $formatter = [],
    CnpjGeneratorOptions|array $generator = [],
    CnpjValidatorOptions|array $validator = [],
) {
    $formatterOptions = $formatter instanceof CnpjFormatterOptions
        ? $formatter
        : new CnpjFormatterOptions(...$formatter);
    $this->formatter = new CnpjFormatter($formatterOptions);
    // ...
}
```

Options instances passed in are stored by reference, so mutating them later affects subsequent calls without per-call overrides.

## PHPDoc on constructor

The aggregator constructor must declare every `@throws` that any of its composed sub-package constructors can raise. Use PHPStan array shape syntax for array parameters:

```php
/**
 * @param CnpjFormatterOptions|array{
 *     hidden?: bool|null,
 *     ...
 * } $formatter
 * @param CnpjGeneratorOptions|array{...} $generator
 * @param CnpjValidatorOptions|array{...} $validator
 *
 * @throws CnpjFormatterOptionsTypeError
 * @throws CnpjFormatterOptionsHiddenRangeInvalidException
 * ...all sub-package throws...
 */
```

`BrUtils` documents `CpfUtils|array{formatter?: ..., generator?: ...}` and `CnpjUtils|array{...}` shapes and lists the propagated CPF and CNPJ exceptions.

## Delegating methods

Each method on the aggregator must directly delegate to the corresponding sub-package instance:

```php
/**
 * @param string|list<string> $cnpjInput
 * @param CnpjFormatterOptions|array{...}|null $options
 *
 * @throws CnpjFormatterInputTypeError If the input is not a string or array of strings.
 */
public function format(
    $cnpjInput,
    $options = null,
    // ...named options...
): string {
    return $this->formatter->format(
        $cnpjInput,
        $options,
        // ...named options...
    );
}
```

Leave the method parameters untyped (with PHPDoc types) so invalid input reaches the leaf class and throws the typed `*InputTypeError` instead of a native `TypeError`. Do not add business logic inside aggregator methods.

## Tests

Aggregator suites use Pest 3 and live in `tests/specs/`:

- `packages/cpf-utils/tests/specs/CpfUtils.spec.php`
- `packages/cnpj-utils/tests/specs/CnpjUtils.spec.php`
- `packages/br-utils/tests/specs/BrUtils.spec.php`

Tests exercise the facade directly against the bundled leaf classes; do not add shared test traits or PHPUnit files. See [`.agents/unit-tests.md`](unit-tests.md).

## Aggregator cascade after sub-package API change

When a leaf package gains or changes an option, method, or exception:

1. Update the aggregator constructor signature and facade PHPDoc for the new option or signature.
2. Add the new `@throws` annotations for any new exceptions.
3. Update or add a delegation method if the leaf package gains a method.
4. Update the aggregator's `README.md` options table and API section.
5. Add a CHANGELOG entry per [`.agents/changelogs.md`](changelogs.md).
6. If the change affects `br-utils`, update `BrUtils` PHPDoc, README, and CHANGELOG as well.

Bundled leaf classes and helpers are exposed through the dependency's autoload, not through a local re-export list.

## Checklist

- [ ] Aggregator constructor accepts `*Options` instances or associative arrays per configurable component
- [ ] No local leaf subclasses, wrapper classes, or helper files
- [ ] Delegation methods call bundled leaf methods directly (no added logic)
- [ ] PHPDoc lists every `@throws` from all composed constructors and delegated methods
- [ ] CHANGELOG entry added if public API changed
- [ ] README options table and API section updated to reflect sub-package option changes
- [ ] Tests validate delegation behavior

## Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).

## Reference

| Concern | Canonical file |
|---------|---------------|
| Domain aggregator facade | `packages/cnpj-utils/src/CnpjUtils.php`, `packages/cpf-utils/src/CpfUtils.php` |
| Top aggregator with `__get` | `packages/br-utils/src/BrUtils.php` |
| Aggregator specs | `packages/cnpj-utils/tests/specs/CnpjUtils.spec.php`, `packages/cpf-utils/tests/specs/CpfUtils.spec.php`, `packages/br-utils/tests/specs/BrUtils.spec.php` |
