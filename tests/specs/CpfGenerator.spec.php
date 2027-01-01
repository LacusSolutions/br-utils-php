<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Lacus\BrUtils\Cpf\CpfCheckDigits;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;

describe('CpfGenerator', function () {
    $assertValidCpf = function (string $cpf): void {
        $digits = preg_replace('/\D/', '', $cpf) ?? '';

        expect((new CpfCheckDigits($digits))->cpf)->toBe($digits);
    };

    describe('constructor', function () {
        describe('when called with no arguments', function () {
            it('creates an instance with default options', function () {
                $defaultOptions = new CpfGeneratorOptions();

                $generator = new CpfGenerator();

                expect($generator->getOptions()->getAll())->toBe($defaultOptions->getAll());
            });
        });

        describe('when called with a `CpfGeneratorOptions` instance', function () {
            it('uses the provided instance directly', function () {
                $options = new CpfGeneratorOptions(
                    format: true,
                    prefix: '123456',
                );

                $generator = new CpfGenerator($options);

                expect($generator->getOptions())->toBe($options);
                expect($generator->getOptions()->getAll())->toBe($options->getAll());
            });

            it('mutates the instance and affects future generate calls', function () {
                $options = new CpfGeneratorOptions(
                    format: false,
                    prefix: '123456',
                );
                $generator = new CpfGenerator($options);

                $options->format = true;
                $options->prefix = '112233';

                expect($generator->getOptions()->format)->toBe(true);
                expect($generator->getOptions()->prefix)->toBe('112233');
            });
        });

        describe('when called with named options', function () {
            it('creates a new `CpfGeneratorOptions` instance from the provided values', function () {
                $options = [
                    'format' => true,
                    'prefix' => '12345',
                ];

                $generator = new CpfGenerator(...$options);

                expect($generator->getOptions())->toBeInstanceOf(CpfGeneratorOptions::class);
                expect($generator->getOptions()->format)->toBe(true);
                expect($generator->getOptions()->prefix)->toBe('12345');
            });
        });

        describe('when called with invalid options', function () {
            it('throws `CpfGeneratorOptionPrefixInvalidException` for invalid prefix', function () {
                expect(function (): void {
                    new CpfGenerator(prefix: '000000000');
                })->toThrow(CpfGeneratorOptionPrefixInvalidException::class, 'CPF generator option "prefix" with value "000000000" is invalid. Zeroed base ID is not eligible.');
            });

            it('throws `CpfGeneratorOptionsTypeError` for non-string prefix', function () {
                expect(function (): void {
                    new CpfGenerator(prefix: 123);
                })->toThrow(CpfGeneratorOptionsTypeError::class, 'CPF generator option "prefix" must be of type string. Got integer number.');
            });
        });
    });

    describe('`generate` method', function () use ($assertValidCpf) {
        $generateWithNamedOptionsInConstructor = function (mixed $format = null, mixed $prefix = null): string {
            $generator = new CpfGenerator(format: $format, prefix: $prefix);

            return $generator->generate();
        };

        $generateWithCpfGeneratorOptionsInstanceInConstructor = function (mixed $format = null, mixed $prefix = null): string {
            $options = new CpfGeneratorOptions(format: $format, prefix: $prefix);
            $generator = new CpfGenerator($options);

            return $generator->generate();
        };

        $generateWithNamedOptionsInMethod = function (mixed $format = null, mixed $prefix = null): string {
            $generator = new CpfGenerator();

            return $generator->generate(format: $format, prefix: $prefix);
        };

        $generateWithCpfGeneratorOptionsInstanceInMethod = function (mixed $format = null, mixed $prefix = null): string {
            $generator = new CpfGenerator();
            $options = new CpfGeneratorOptions(format: $format, prefix: $prefix);

            return $generator->generate($options);
        };

        $generateContexts = [
            [
                'when options are passed to constructor as named arguments',
                $generateWithNamedOptionsInConstructor,
            ],
            [
                'when options are passed to constructor as CpfGeneratorOptions instance',
                $generateWithCpfGeneratorOptionsInstanceInConstructor,
            ],
            [
                'when options are passed to method as named arguments',
                $generateWithNamedOptionsInMethod,
            ],
            [
                'when options are passed to method as CpfGeneratorOptions instance',
                $generateWithCpfGeneratorOptionsInstanceInMethod,
            ],
        ];

        foreach ($generateContexts as $generateContext) {
            [$description, $generate] = $generateContext;

            describe($description, function () use ($generate, $assertValidCpf) {
                describe('when no options are passed', function () use ($generate, $assertValidCpf) {
                    it('returns an 11-character string with only numbers', function () use ($generate) {
                        for ($i = 0; $i < 100; $i++) {
                            $result = $generate();

                            expect($result)->toHaveLength(11);
                            expect($result)->not->toMatch('/[a-z]/i');
                            expect($result)->not->toMatch('/[.\/-]/');
                            expect($result)->toMatch('/^\d+$/');
                        }
                    });

                    it('returns a CPF with valid check digits', function () use ($generate, $assertValidCpf) {
                        for ($i = 0; $i < 25; $i++) {
                            $assertValidCpf($generate());
                        }
                    });

                    it('returns different values on successive calls', function () use ($generate) {
                        // In 100 calls, 1 value can repeat at most.
                        $expectedDifferentValues = 99;

                        /** @var list<string> $results */
                        $results = [];

                        for ($i = 0; $i < 100; $i++) {
                            $results[] = $generate();
                        }

                        $unique = array_unique($results);
                        $count = count($unique);

                        expect($count)->toBeGreaterThanOrEqual($expectedDifferentValues);
                    });
                });

                describe('when `format` option is `true`', function () use ($generate, $assertValidCpf) {
                    it('returns a 14-character string with numbers and punctuation', function () use ($generate) {
                        for ($i = 0; $i < 100; $i++) {
                            $result = $generate(format: true);

                            expect($result)->toHaveLength(14);
                            expect($result)->not->toMatch('/[a-z]/i');
                            expect($result)->toMatch('/[.\/-]/');
                            expect($result)->toMatch('/\d{2,3}/');
                        }
                    });

                    it('contains 2 numeric check digits', function () use ($generate) {
                        for ($i = 0; $i < 100; $i++) {
                            $result = $generate(format: true);

                            expect($result)->toMatch('/\d{2}$/');
                        }
                    });

                    it('returns a string with standard CPF formatting', function () use ($generate) {
                        for ($i = 0; $i < 100; $i++) {
                            $result = $generate(format: true);

                            expect($result)->toMatch('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/');
                        }
                    });

                    it('returns a formatted CPF with valid check digits', function () use ($generate, $assertValidCpf) {
                        for ($i = 0; $i < 25; $i++) {
                            $assertValidCpf($generate(format: true));
                        }
                    });

                    it('returns different values on successive calls', function () use ($generate) {
                        // In 100 calls, 1 value can repeat at most.
                        $expectedDifferentValues = 99;

                        /** @var list<string> $results */
                        $results = [];

                        for ($i = 0; $i < 100; $i++) {
                            $results[] = $generate(format: true);
                        }

                        $unique = array_unique($results);
                        $count = count($unique);

                        expect($count)->toBeGreaterThanOrEqual($expectedDifferentValues);
                    });
                });

                describe('when `prefix` option is passed', function () use ($generate, $assertValidCpf) {
                    it('returns an 11-character string with prefix "%s"', function (string $prefix) use ($generate, $assertValidCpf) {
                        for ($i = 0; $i < 100; $i++) {
                            $result = $generate(prefix: $prefix);

                            expect($result)->toHaveLength(11);
                            expect($result)->toMatch('/^\d+$/');
                            expect($result)->toMatch('/^' . preg_quote($prefix, '/') . '/');
                            $assertValidCpf($result);
                        }
                    })->with([
                        '1',
                        '12',
                        '123',
                        '1234',
                        '12345',
                        '123456',
                        '1234567',
                        '12345678',
                        '123456789',
                    ]);

                    it('ignores characters after the 9th position', function () use ($generate) {
                        $result = $generate(prefix: '12345678910');

                        expect($result)->toHaveLength(11);
                        expect($result)->not->toMatch('/10$/');
                        expect($result)->toMatch('/^123456789\d{2}$/');
                    });

                    it('always generates the same CPF with the same 9-digit prefix', function () use ($generate) {
                        $prefix = '987654321';

                        /** @var list<string> $results */
                        $results = [];

                        for ($i = 0; $i < 100; $i++) {
                            $results[] = $generate(prefix: $prefix);
                        }

                        $unique = array_unique($results);
                        $count = count($unique);

                        expect($count)->toBe(1);
                    });

                    it('strips non-numeric characters from prefix before generating', function () use ($generate) {
                        $result = $generate(
                            prefix: 'ABC.123.DEF.456.GHI.789',
                            format: false,
                        );

                        expect($result)->toMatch('/^123456789\d{2}$/');
                    });

                    it('returns a valid CPF with a formatted prefix', function () use ($generate, $assertValidCpf) {
                        $result = $generate(
                            prefix: '123.456.789',
                            format: false,
                        );

                        expect($result)->toHaveLength(11);
                        expect($result)->toMatch('/^123456789\d{2}$/');
                        $assertValidCpf($result);
                    });
                });

                describe('when different options are passed', function () use ($generate) {
                    describe('when `format = true` and `prefix = "12345678"`', function () use ($generate) {
                        it('returns a 14-character CPF', function () use ($generate) {
                            $result = $generate(
                                format: true,
                                prefix: '12345678',
                            );

                            expect($result)->toHaveLength(14);
                            expect($result)->not->toMatch('/[a-z]/i');
                            expect($result)->toMatch('/^123\.456\.78\d-\d{2}$/');
                        });
                    });
                });
            });
        }
    });

    describe('when merging per-call options over instance defaults', function () {
        it('preserves the configured prefix when only `format` is overridden', function () {
            $generator = new CpfGenerator(prefix: '12345678', format: true);

            $overridden = $generator->generate(format: false);
            $defaults = $generator->generate();

            expect($overridden)->toMatch('/^12345678\d{3}$/');
            expect($defaults)->toMatch('/^123\.456\.78\d-\d{2}$/');
        });

        it('preserves the configured format when only `prefix` is overridden', function () {
            $generator = new CpfGenerator(prefix: '12345678', format: true);

            $overridden = $generator->generate(prefix: '11222333');
            $defaults = $generator->generate();

            expect($overridden)->toMatch('/^112\.223\.33\d-\d{2}$/');
            expect($defaults)->toMatch('/^123\.456\.78\d-\d{2}$/');
        });

        it('retains instance defaults after a per-call `CpfGeneratorOptions` instance', function () {
            $generator = new CpfGenerator(prefix: '12345678', format: true);
            $options = new CpfGeneratorOptions(format: false, prefix: '12345678');

            $overridden = $generator->generate($options);
            $defaults = $generator->generate();

            expect($overridden)->toMatch('/^12345678\d{3}$/');
            expect($defaults)->toMatch('/^123\.456\.78\d-\d{2}$/');
        });
    });
});
