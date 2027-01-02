---
id: unit-tests
title: Package unit tests
scope: packages/*/tests/
triggers:
  - writing or updating unit tests
  - adding test coverage for new behavior
  - fixing failing tests
  - reviewing test changes
  - running package tests
---

# unit-tests

Write and maintain unit tests under `packages/<pkg>/tests/` using the established br-utils-php conventions.

## Repository constraints

### Test runners

All packages use **Pest 3** except the `commons` foundation package, which keeps its **PHPUnit 10** suite.

| Layer | Runner | Applies to |
|-------|--------|------------|
| **v2** | **Pest 3** | All CPF and CNPJ packages plus `br-utils` |
| **Foundation** | **PHPUnit 10** | `commons` |

Use Pest with `tests/specs/` and `.pest.config.xml` for v2 packages; match the CPF and CNPJ sibling packages as references. `commons` keeps `tests/*Test.php` and `phpunit.xml`.

### Location and naming

**Pest (v2):**
- Tests live under `tests/` with the `.spec.php` suffix; most packages use `tests/specs/` (`cpf-dv` uses `tests/Specs/`, `cnpj-dv` uses `tests/specs/`).
- Name the file after the class under test: `CnpjFormatter` → `tests/specs/CnpjFormatter.spec.php`.
- `tests/Pest.php` configures the base `TestCase` and isolated-process groups where used; test doubles live under `tests/Mocks/` or `tests/mocks/`.

**Foundation (PHPUnit):**
- Tests live in `packages/commons/tests/` with the `Test.php` suffix.

### Test config

- **Pest:** `.pest.config.xml` (PHPUnit schema, `pestphp/pest` runner).
- **Foundation:** `phpunit.xml` (`phpunit/phpunit` runner).

### Imports

- Pest specs use the package's autoload-dev namespace: `Lacus\BrUtils\Tests\{Cpf|Cnpj}\` for CPF/CNPJ packages, `Lacus\BrUtils\Tests\` for `br-utils`, `Lacus\BrUtils\Tests\Commons\` for `commons`, and `Lacus\BrUtils\Cpf\Tests\Specs` for `cpf-dv`.
- Aggregator specs import bundled leaf classes from `vendor/` using the shared domain namespace (`Lacus\BrUtils\Cpf\`, `Lacus\BrUtils\Cnpj\`); `br-utils` specs also import `Lacus\BrUtils`.
- Always include `declare(strict_types=1);` and the package's test namespace.

### Lint

Tests are linted with the package's sources: `composer run lint:ci`. Follow existing patterns in sibling test files.

### Changelog

Test-only changes are dev-only. Do not add a changelog entry for test edits, coverage tooling, or test refactors with no user-facing change.

### Package-level overrides

Before applying this harness, check whether the target package defines `packages/<pkg>/AGENTS.md` or `packages/<pkg>/.agents/`. If either exists and contradicts this file on the same topic, **follow the package-level instruction** (see [`.agents/README.md`](README.md#instruction-precedence)).

---

## Before writing tests

1. Check for `packages/<pkg>/AGENTS.md` and `packages/<pkg>/.agents/`; apply overrides when present.
2. Read the source file(s) under test and list public behaviors, options, and error paths.
3. Skim existing specs in `packages/<pkg>/tests/` and match structure, naming, and assertion style.
4. Identify the **package archetype** (see below); only create or extend the test files that archetype uses.

---

## Package archetypes

| Archetype | Examples | Typical test files |
|-----------|----------|-------------------|
| **Foundation** | `commons` | `*Test.php` (PHPUnit) |
| **Single-purpose (v2)** | `cnpj-fmt`, `cnpj-val`, `cnpj-gen`, `cnpj-dv`, `cpf-fmt`, `cpf-val`, `cpf-gen`, `cpf-dv` | Main class spec, options spec where applicable, exceptions spec, helper spec |
| **Aggregator** | `cnpj-utils`, `cpf-utils`, `br-utils` | Facade spec (`{Domain}Utils.spec.php` / `BrUtils.spec.php`) exercising delegation to bundled leaf packages |

---

## Test file roles (Pest)

| File pattern | Tests |
|--------------|-------|
| `{ClassName}.spec.php` | Primary class: constructor, methods, edge cases, `onFail` |
| `{ClassName}Options.spec.php` | Options class: defaults, validation, invalid inputs |
| `Exceptions.spec.php` | Exception classes: inheritance, message, properties |
| `{domain}-{role}.spec.php` | snake_case helper (e.g. `cnpj-fmt.spec.php`): delegates to class; input/output contract |
| `{ClassName}.isolated.spec.php` | Tests that need process isolation (see below) |

---

## Structure and style (Better Specs / Pest)

```php
<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cnpj;

use Lacus\BrUtils\Cnpj\CnpjFormatter;
use Lacus\BrUtils\Cnpj\CnpjFormatterOptions;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterInputTypeError;

describe('CnpjFormatter', function () {
    describe('constructor', function () {
        describe('when called with no arguments', function () {
            it('creates an instance with default options', function () {
                $formatter = new CnpjFormatter();
                $defaults = new CnpjFormatterOptions();

                expect($formatter->getOptions()->getAll())->toBe($defaults->getAll());
            });
        });
    });

    describe('`format` method', function () {
        describe('when input is a valid CNPJ string', function () {
            it('returns the formatted CNPJ', function () {
                $result = (new CnpjFormatter())->format('03603568000195');

                expect($result)->toBe('03.603.568/0001-95');
            });
        });
    });
});
```

### Rules

- **`describe`**: component or context (class name, method name in backticks, or `when <condition>`).
- **`it`**: one behavior per example; present-tense phrasing (`returns …`, `throws …`, `calls onFail …`).
- **Nesting**: group by method, input type, or option.
- **Arrange-act-assert**: keep each `it` focused.
- **`beforeEach`**: per-example shared setup; `beforeAll` only for expensive shared setup.

### Error and exception testing (v2)

Two patterns:

1. **Thrown type errors**: assert the exception class and property:

```php
it('throws CnpjFormatterInputTypeError when input is not a string', function () {
    expect(fn () => (new CnpjFormatter())->format(123))
        ->toThrow(CnpjFormatterInputTypeError::class);
});
```

2. **`onFail` callback**: pass a spy closure in the options and assert it is called with the correct exception:

```php
it('calls onFail when length is invalid', function () {
    $called = false;
    $formatter = new CnpjFormatter(onFail: function ($value, $exception) use (&$called) {
        $called = true;
        return '';
    });

    $formatter->format('123');

    expect($called)->toBeTrue();
});
```

### PHPUnit style (`commons` foundation)

`packages/commons` is the only PHPUnit package. Follow existing tests in `packages/commons/tests/`: extend `TestCase`, use the existing method naming style, and do not introduce Pest matchers in PHPUnit files.

### Isolated-process tests

`cpf-gen` and `cnpj-gen` mark `*.isolated.spec.php` specs with the `isolated-process-tests` group via `tests/Pest.php`; their `composer test` runs Pest twice (`--group isolated-process-tests` and `--exclude-group isolated-process-tests`). Mark tests that depend on process-global state (for example Mockery aliases) the same way, and document why isolation is needed. Some other packages keep the same split in their composer scripts.

### External API tests

Do not add new external API test dependencies without developer approval.

---

## Running tests

From the repo root:

| Goal | Command |
|------|---------|
| All packages | `composer run test:all` |
| Single CNPJ package | `composer run test:cnpj-fmt` (or `cnpj-gen`, `cnpj-val`, `cnpj-utils`; run `cnpj-dv` from its package directory) |
| Single CPF package | `composer run test:cpf-fmt` (or `cpf-gen`, `cpf-val`, `cpf-utils`; run `cpf-dv` from its package directory) |
| `br-utils` | `composer run test:br-utils` |
| `commons` (foundation) | `composer run test:commons` |
| By role | `composer run test:formatters`, `test:generators`, `test:validators`, `test:utils` |
| By domain | `composer run test:cnpj`, `test:cpf` |

From a **package directory** (`packages/<pkg>/`):

| Goal | Command |
|------|---------|
| Run tests | `composer run test` |
| With HTML coverage | `composer run test:cov` (Pest packages); `composer run test-coverage` (`commons`) |
| Watch mode | `composer run test:watch` (only packages that define the script) |

---

## Checklist for agents

When implementing or reviewing test changes:

- [ ] New behavior has at least one `it` in the appropriate `*.spec.php` (or `*Test.php` for `commons`)
- [ ] Error paths covered: type errors (`throw`), length/business failures (`onFail`), invalid options
- [ ] Options class tests cover defaults and all validation branches
- [ ] Exception spec verifies inheritance chain and message
- [ ] Style matches siblings: nested `describe`, Better Specs naming, Pest 3 (or PHPUnit for `commons`)
- [ ] `composer run test:<pkg>` passes
- [ ] No new test frameworks or dependencies without developer approval
