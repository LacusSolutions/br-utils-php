<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;
use Throwable;

describe('CpfGeneratorOptions', function () {
    $defaultParameters = [
        'format' => CpfGeneratorOptions::DEFAULT_FORMAT,
        'prefix' => CpfGeneratorOptions::DEFAULT_PREFIX,
    ];

    describe('constructor', function () use ($defaultParameters) {
        describe('when called with no parameters', function () use ($defaultParameters) {
            it('sets all options to default values', function () use ($defaultParameters) {
                $options = new CpfGeneratorOptions();

                expect($options->getAll())->toBe($defaultParameters);
            });
        });

        describe('when called with all parameters with `null` values', function () use ($defaultParameters) {
            it('sets all options to default values', function () use ($defaultParameters) {
                $options = new CpfGeneratorOptions(
                    format: null,
                    prefix: null,
                );

                expect($options->getAll())->toBe($defaultParameters);
            });
        });

        describe('when called with all parameters', function () {
            it('sets all options to the provided values', function () {
                $parameters = [
                    'format' => true,
                    'prefix' => '12345',
                ];

                $options = new CpfGeneratorOptions(...$parameters);

                expect($options->getAll())->toBe($parameters);
            });
        });

        describe('when called with some parameters', function () use ($defaultParameters) {
            it('sets only the provided non-nullish values', function () use ($defaultParameters) {
                $options = new CpfGeneratorOptions(
                    prefix: null,
                    format: true,
                );

                expect($options->getAll())->toBe([
                    ...$defaultParameters,
                    'format' => true,
                ]);
            });
        });

        describe('when called with overrides parameters', function () {
            it('uses last param option with 2 params', function () {
                $options = new CpfGeneratorOptions(
                    overrides: [
                        ['prefix' => '12345'],
                        ['prefix' => '11222333'],
                    ],
                );

                expect($options->prefix)->toBe('11222333');
            });

            it('uses last param option with 1 array and 1 object instance', function () {
                $options = new CpfGeneratorOptions(
                    overrides: [
                        ['prefix' => '12345'],
                        new CpfGeneratorOptions(prefix: '11222333'),
                    ],
                );

                expect($options->prefix)->toBe('11222333');
            });

            it('uses last param option with 5 params', function () {
                $options = new CpfGeneratorOptions(
                    overrides: [
                        ['prefix' => '123456789'],
                        new CpfGeneratorOptions(prefix: '22222222'),
                        ['prefix' => '333333334'],
                        new CpfGeneratorOptions(prefix: '44444444'),
                        ['prefix' => '555555556'],
                    ],
                );

                expect($options->prefix)->toBe('555555556');
            });
        });
    });

    describe('`format` property', function () use ($defaultParameters) {
        describe('when setting to a boolean value', function () {
            it('sets `format` to `true`', function () {
                $options = new CpfGeneratorOptions(format: false);

                $options->format = true;

                expect($options->format)->toBeTrue();
            });

            it('sets `format` to `false`', function () {
                $options = new CpfGeneratorOptions(format: true);

                $options->format = false;

                expect($options->format)->toBeFalse();
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfGeneratorOptions(format: !CpfGeneratorOptions::DEFAULT_FORMAT);

                $options->format = null;

                expect($options->format)->toBe($defaultParameters['format']);
            });
        });

        describe('when setting to a non-boolean value', function () {
            it('coerces object value to `true`', function () {
                $options = new CpfGeneratorOptions(format: false);

                $options->format = (object) ['not' => 'a boolean'];

                expect($options->format)->toBeTrue();
            });

            it('coerces truthy string value to `true`', function () {
                $options = new CpfGeneratorOptions(format: false);

                $options->format = 'not a boolean';

                expect($options->format)->toBeTrue();
            });

            it('coerces truthy number value to `true`', function () {
                $options = new CpfGeneratorOptions(format: false);

                $options->format = 123;

                expect($options->format)->toBeTrue();
            });

            it('coerces empty string value to `false`', function () {
                $options = new CpfGeneratorOptions(format: false);

                $options->format = '';

                expect($options->format)->toBeFalse();
            });

            it('coerces zero number value to `false`', function () {
                $options = new CpfGeneratorOptions(format: false);

                $options->format = 0;

                expect($options->format)->toBeFalse();
            });
        });
    });

    describe('`prefix` property', function () use ($defaultParameters) {
        describe('when setting to a valid string value', function () {
            it('sets `prefix` to the provided value', function () {
                $options = new CpfGeneratorOptions(prefix: '12345');

                $options->prefix = '11222333';

                expect($options->prefix)->toBe('11222333');
            });

            it('strips non-numeric characters from the provided value', function () {
                $options = new CpfGeneratorOptions();

                $options->prefix = '123.ABC.def';

                expect($options->prefix)->toBe('123');
            });

            it('ignores extra characters from the provided value', function () {
                $options = new CpfGeneratorOptions();

                $options->prefix = '12345678910';

                expect($options->prefix)->toBe('123456789');
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfGeneratorOptions(prefix: '12345');

                $options->prefix = null;

                expect($options->prefix)->toBe($defaultParameters['prefix']);
            });
        });

        describe('when setting to a non-string value', function () {
            it('throws `CpfGeneratorOptionsTypeError` with an object', function () {
                $options = new CpfGeneratorOptions();

                expect(function () use ($options): void {
                    $options->prefix = (object) ['not' => 'a string'];
                })->toThrow(CpfGeneratorOptionsTypeError::class, 'CPF generator option "prefix" must be of type string. Got object.');
            });

            it('throws `CpfGeneratorOptionsTypeError` with a number', function () {
                $options = new CpfGeneratorOptions();

                expect(function () use ($options): void {
                    $options->prefix = 123;
                })->toThrow(CpfGeneratorOptionsTypeError::class, 'CPF generator option "prefix" must be of type string. Got integer number.');
            });

            it('throws `CpfGeneratorOptionsTypeError` with a boolean', function () {
                $options = new CpfGeneratorOptions();

                expect(function () use ($options): void {
                    $options->prefix = true;
                })->toThrow(CpfGeneratorOptionsTypeError::class, 'CPF generator option "prefix" must be of type string. Got boolean.');
            });
        });

        describe('when setting to an invalid string', function () {
            it('throws `CpfGeneratorOptionPrefixInvalidException` with base ID all zeros', function () {
                $options = new CpfGeneratorOptions();

                expect(function () use ($options): void {
                    $options->prefix = '000000000';
                })->toThrow(CpfGeneratorOptionPrefixInvalidException::class, 'CPF generator option "prefix" with value "000000000" is invalid. Zeroed base ID is not eligible.');
            });

            it('throws `CpfGeneratorOptionPrefixInvalidException` with repeated digits', function (string $prefix) {
                $options = new CpfGeneratorOptions();

                expect(function () use ($options, $prefix): void {
                    $options->prefix = $prefix;
                })->toThrow(CpfGeneratorOptionPrefixInvalidException::class, "CPF generator option \"prefix\" with value \"{$prefix}\" is invalid. Repeated digits are not considered valid.");
            })->with([
                '111111111',
                '222222222',
                '333333333',
                '444444444',
                '555555555',
                '666666666',
                '777777777',
                '888888888',
                '999999999',
            ]);

            it('does not throw exception with fewer than 9 repeated digits', function () {
                $options = new CpfGeneratorOptions();

                expect(function () use ($options): void {
                    $options->prefix = '11111111';
                })->not->toThrow(Throwable::class);
            });
        });
    });

    describe('recursive option values', function () {
        it('throws `CpfGeneratorOptionsTypeError` for self-referential prefix arrays', function () {
            $prefix = [];
            $prefix[0] = &$prefix;

            expect(function () use ($prefix): void {
                new CpfGeneratorOptions(prefix: $prefix);
            })->toThrow(CpfGeneratorOptionsTypeError::class);
        });
    });

    describe('`set` method', function () {
        it('updates only the provided options and keeps the others', function () {
            $options = new CpfGeneratorOptions(format: true, prefix: '12345');

            $options->set(prefix: '11222333');

            expect($options->getAll())->toBe([
                'format' => true,
                'prefix' => '11222333',
            ]);
        });

        it('keeps current values for `null` arguments', function () {
            $options = new CpfGeneratorOptions(format: true, prefix: '12345');

            $options->set(format: null, prefix: null);

            expect($options->getAll())->toBe([
                'format' => true,
                'prefix' => '12345',
            ]);
        });

        it('returns the options instance', function () {
            $options = new CpfGeneratorOptions();

            expect($options->set(format: true))->toBe($options);
        });

        it('leaves all options unchanged when a rejected update throws', function () {
            $options = new CpfGeneratorOptions(format: false, prefix: '12345678');

            expect(function () use ($options): void {
                $options->set(format: true, prefix: '000000000');
            })->toThrow(CpfGeneratorOptionPrefixInvalidException::class);

            expect($options->getAll())->toBe([
                'format' => false,
                'prefix' => '12345678',
            ]);
        });
    });

    describe('`getAll` method', function () {
        it('returns the all properties with expected types', function () {
            $all = (new CpfGeneratorOptions())->getAll();

            expect($all['format'])->toBeBool();
            expect($all['prefix'])->toBeString();
        });
    });
});
