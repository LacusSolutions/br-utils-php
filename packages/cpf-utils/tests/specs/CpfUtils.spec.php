<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Lacus\BrUtils\Cpf\CpfUtils;
use Lacus\BrUtils\Cpf\CpfValidator;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;

describe('CpfUtils', function () {
    describe('constructor', function () {
        describe('when called with no arguments', function () {
            it('creates an instance with default options', function () {
                $defaultFormatterOptions = new CpfFormatterOptions();
                $defaultGeneratorOptions = new CpfGeneratorOptions();

                $utils = new CpfUtils();

                expect($utils->getFormatter()->getOptions()->getAll())->toBe($defaultFormatterOptions->getAll());
                expect($utils->getGenerator()->getOptions()->getAll())->toBe($defaultGeneratorOptions->getAll());
            });
        });

        describe('when called with arguments', function () {
            it('configures formatter and generator from arrays', function () {
                $formatterOptions = ['dashKey' => '|'];
                $generatorOptions = ['format' => true, 'prefix' => '12345'];

                $utils = new CpfUtils(
                    formatter: $formatterOptions,
                    generator: $generatorOptions,
                );

                expect($utils->getFormatter()->getOptions()->getAll())->toMatchArray($formatterOptions);
                expect($utils->getGenerator()->getOptions()->getAll())->toMatchArray($generatorOptions);
            });

            it('uses provided options instances directly', function () {
                $formatterOptions = new CpfFormatterOptions(dashKey: '|');
                $generatorOptions = new CpfGeneratorOptions(format: true);

                $utils = new CpfUtils(
                    formatter: $formatterOptions,
                    generator: $generatorOptions,
                );

                expect($utils->getFormatter()->getOptions())->toBe($formatterOptions);
                expect($utils->getGenerator()->getOptions())->toBe($generatorOptions);
            });

            it('mutates shared options instances and affects later calls', function () {
                $formatterOptions = new CpfFormatterOptions(hidden: false);
                $generatorOptions = new CpfGeneratorOptions(format: false);
                $utils = new CpfUtils(
                    formatter: $formatterOptions,
                    generator: $generatorOptions,
                );

                $formatterOptions->hidden = true;
                $generatorOptions->format = true;

                expect($utils->getFormatter()->getOptions()->getAll())->toMatchArray([
                    'hidden' => true,
                ]);
                expect($utils->getGenerator()->getOptions()->getAll())->toMatchArray([
                    'format' => true,
                ]);
            });
        });

        describe('when called with invalid options', function () {
            it('throws formatter exceptions for invalid formatter options', function () {
                expect(function () {
                    new CpfUtils(formatter: ['hiddenStart' => -1]);
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class);

                expect(function () {
                    new CpfUtils(formatter: ['dashKey' => "\u{00e5}"]);
                })->toThrow(CpfFormatterOptionsForbiddenKeyCharacterException::class);

                expect(function () {
                    new CpfUtils(formatter: ['dashKey' => 123]);
                })->toThrow(CpfFormatterOptionsTypeError::class);
            });

            it('throws generator exceptions for invalid generator options', function () {
                expect(function () {
                    new CpfUtils(generator: ['prefix' => '000000000']);
                })->toThrow(CpfGeneratorOptionPrefixInvalidException::class);

                expect(function () {
                    new CpfUtils(generator: ['prefix' => 123]);
                })->toThrow(CpfGeneratorOptionsTypeError::class);
            });
        });
    });

    describe('resources accessors', function () {
        it('returns the formatter instance used internally', function () {
            $utils = new CpfUtils();

            expect($utils->getFormatter())->toBeInstanceOf(CpfFormatter::class);
        });

        it('returns the generator instance used internally', function () {
            $utils = new CpfUtils();

            expect($utils->getGenerator())->toBeInstanceOf(CpfGenerator::class);
        });

        it('returns the validator instance used internally', function () {
            $utils = new CpfUtils();

            expect($utils->getValidator())->toBeInstanceOf(CpfValidator::class);
        });
    });

    describe('`format` method', function () {
        /**
         * @param string|list<string> $cpf
         * @param ?string $dashKey
         */
        $formatWithNamedOptionsInConstructor = function ($cpf, $dashKey = null): string {
            $utils = new CpfUtils(formatter: ['dashKey' => $dashKey]);

            return $utils->format($cpf);
        };

        /**
         * @param string|list<string> $cpf
         * @param ?string $dashKey
         */
        $formatWithFormatterOptionsInConstructor = function ($cpf, $dashKey = null): string {
            $options = new CpfFormatterOptions(dashKey: $dashKey);
            $utils = new CpfUtils(formatter: $options);

            return $utils->format($cpf);
        };

        /**
         * @param string|list<string> $cpf
         * @param ?string $dashKey
         */
        $formatWithNamedOptionsInMethod = function ($cpf, $dashKey = null): string {
            $utils = new CpfUtils();

            return $utils->format($cpf, dashKey: $dashKey);
        };

        /**
         * @param string|list<string> $cpf
         * @param ?string $dashKey
         */
        $formatWithFormatterOptionsInMethod = function ($cpf, $dashKey = null): string {
            $utils = new CpfUtils();
            $options = new CpfFormatterOptions(dashKey: $dashKey);

            return $utils->format($cpf, $options);
        };

        /**
         * @param string|list<string> $cpf
         * @param ?string $dashKey
         */
        $formatWithOptionsArrayInMethod = function ($cpf, $dashKey = null): string {
            $utils = new CpfUtils();

            return $utils->format($cpf, ['dashKey' => $dashKey]);
        };

        $formatContexts = [
            ['when options are passed to constructor as an array', $formatWithNamedOptionsInConstructor],
            ['when options are passed to constructor as a `CpfFormatterOptions` instance', $formatWithFormatterOptionsInConstructor],
            ['when options are passed to the method as named arguments', $formatWithNamedOptionsInMethod],
            ['when options are passed to the method as a `CpfFormatterOptions` instance', $formatWithFormatterOptionsInMethod],
            ['when options are passed to the method as an array', $formatWithOptionsArrayInMethod],
        ];

        foreach ($formatContexts as $formatContext) {
            [$description, $format] = $formatContext;

            describe($description, function () use ($format) {
                it('matches `CpfFormatter::format` behavior', function () use ($format) {
                    $input = '11144477735';
                    $formatter = new CpfFormatter();

                    $result = $format($input);

                    expect($result)->toBe($formatter->format($input));
                });

                it('forwards formatting options', function () use ($format) {
                    $input = '11144477735';
                    $dashKey = '|';

                    $result = $format($input, $dashKey);

                    expect($result)->toBe("111.444.777{$dashKey}35");
                });
            });
        }

        it('applies constructor formatter defaults when method options are omitted', function () {
            $utils = new CpfUtils(
                formatter: [
                    'hidden' => true,
                    'hiddenKey' => '#',
                ],
            );

            $result = $utils->format('11144477735');

            expect($result)->toBe('111.###.###-##');
        });

        it('does not mutate instance defaults when applying per-call options', function () {
            $utils = new CpfUtils(formatter: ['dashKey' => '|']);

            expect($utils->format('11144477735', dashKey: '_'))->toBe('111.444.777_35');
            expect($utils->format('11144477735'))->toBe('111.444.777|35');
        });

        it('formats a list of strings', function () {
            $utils = new CpfUtils();

            $result = $utils->format(['111', '444', '777', '35']);

            expect($result)->toBe('111.444.777-35');
        });

        it('throws CpfFormatterInputTypeError when input is invalid type', function () {
            $utils = new CpfUtils();

            expect(fn () => $utils->format(12345))->toThrow(CpfFormatterInputTypeError::class);
        });
    });

    describe('`generate` method', function () {
        /**
         * @param ?bool $format
         * @param ?string $prefix
         */
        $generateWithNamedOptionsInConstructor = function ($format = null, $prefix = null): string {
            $utils = new CpfUtils(generator: compact('format', 'prefix'));

            return $utils->generate();
        };

        /**
         * @param ?bool $format
         * @param ?string $prefix
         */
        $generateWithGeneratorOptionsInConstructor = function ($format = null, $prefix = null): string {
            $options = new CpfGeneratorOptions(format: $format, prefix: $prefix);
            $utils = new CpfUtils(generator: $options);

            return $utils->generate();
        };

        /**
         * @param ?bool $format
         * @param ?string $prefix
         */
        $generateWithNamedOptionsInMethod = function ($format = null, $prefix = null): string {
            $utils = new CpfUtils();

            return $utils->generate(format: $format, prefix: $prefix);
        };

        /**
         * @param ?bool $format
         * @param ?string $prefix
         */
        $generateWithGeneratorOptionsInMethod = function ($format = null, $prefix = null): string {
            $utils = new CpfUtils();
            $options = new CpfGeneratorOptions(format: $format, prefix: $prefix);

            return $utils->generate($options);
        };

        $generateContexts = [
            ['when options are passed to constructor as an array', $generateWithNamedOptionsInConstructor],
            ['when options are passed to constructor as a `CpfGeneratorOptions` instance', $generateWithGeneratorOptionsInConstructor],
            ['when options are passed to the method as named arguments', $generateWithNamedOptionsInMethod],
            ['when options are passed to the method as a `CpfGeneratorOptions` instance', $generateWithGeneratorOptionsInMethod],
        ];

        foreach ($generateContexts as $generateContext) {
            [$description, $generate] = $generateContext;

            describe($description, function () use ($generate) {
                it('matches `CpfGenerator::generate` behavior', function () use ($generate) {
                    $generator = new CpfGenerator();

                    $result = $generate();

                    expect($result)->toMatch('/^\d{11}$/');
                    expect(strlen($result))->toBe(strlen($generator->generate()));
                });

                it('forwards generation options', function () use ($generate) {
                    $options = [
                        'format' => true,
                        'prefix' => '12345',
                    ];

                    $result = $generate(...$options);

                    expect($result)->toMatch('/^123\.45\d\.\d{3}-\d{2}$/');
                });

                it('returns a deterministic CPF for a full 9-digit prefix', function () use ($generate) {
                    $prefix = '123456789';
                    $results = [];

                    for ($i = 0; $i < 20; $i++) {
                        $results[] = $generate(prefix: $prefix);
                    }

                    $uniqueValues = array_unique($results);

                    expect(array_values($uniqueValues))->toBe(['12345678909']);
                });
            });
        }

        it('applies constructor generator defaults when method options are omitted', function () {
            $utils = new CpfUtils(
                generator: [
                    'format' => true,
                    'prefix' => '123456789',
                ],
            );

            $result = $utils->generate();

            expect($result)->toBe('123.456.789-09');
        });

        it('does not mutate instance defaults when applying per-call options', function () {
            $utils = new CpfUtils(generator: ['format' => true]);

            $result = $utils->generate(format: false);

            expect($result)->toMatch('/^\d{11}$/');
            expect($utils->generate())->toMatch('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/');
        });
    });

    describe('`isValid` method', function () {
        it('matches `CpfValidator::isValid` behavior', function () {
            $input = '11144477735';
            $utils = new CpfUtils();
            $validator = new CpfValidator();

            $result = $utils->isValid($input);

            expect($result)->toBe($validator->isValid($input));
        });

        it('validates formatted and unformatted CPF strings', function () {
            $utils = new CpfUtils();

            expect($utils->isValid('11144477735'))->toBeTrue();
            expect($utils->isValid('111.444.777-35'))->toBeTrue();
            expect($utils->isValid(['111', '444', '777', '35']))->toBeTrue();
        });

        it('returns false for invalid CPF strings', function () {
            $utils = new CpfUtils();

            expect($utils->isValid('11144477736'))->toBeFalse();
            expect($utils->isValid('11111111111'))->toBeFalse();
            expect($utils->isValid('123'))->toBeFalse();
        });

        it('throws CpfValidatorInputTypeError when input is invalid type', function () {
            $utils = new CpfUtils();

            expect(fn () => $utils->isValid(11144477735))->toThrow(CpfValidatorInputTypeError::class);
        });
    });
});
