<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests;

use Lacus\BrUtils;
use Lacus\BrUtils\Cnpj\CnpjFormatter;
use Lacus\BrUtils\Cnpj\CnpjFormatterOptions;
use Lacus\BrUtils\Cnpj\CnpjGenerator;
use Lacus\BrUtils\Cnpj\CnpjGeneratorOptions;
use Lacus\BrUtils\Cnpj\CnpjUtils;
use Lacus\BrUtils\Cnpj\CnpjValidator;
use Lacus\BrUtils\Cnpj\CnpjValidatorOptions;
use Lacus\BrUtils\Cnpj\Enums\CnpjType as CnpjGenerationType;
use Lacus\BrUtils\Cnpj\Enums\CnpjValidationType;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjGeneratorOptionsTypeError;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjGeneratorOptionTypeInvalidException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjValidatorOptionTypeInvalidException;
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

describe('BrUtils', function () {
    describe('constructor', function () {
        describe('when called with no arguments', function () {
            it('creates an instance with necessary resource instances', function () {
                $defaultCpfFormatterOptions = new CpfFormatterOptions();
                $defaultCpfGeneratorOptions = new CpfGeneratorOptions();
                $defaultCnpjFormatterOptions = new CnpjFormatterOptions();
                $defaultCnpjGeneratorOptions = new CnpjGeneratorOptions();
                $defaultCnpjValidatorOptions = new CnpjValidatorOptions();

                $utils = new BrUtils();

                expect($utils->cpf->getFormatter()->getOptions()->getAll())->toMatchArray($defaultCpfFormatterOptions->getAll());
                expect($utils->cpf->getGenerator()->getOptions()->getAll())->toMatchArray($defaultCpfGeneratorOptions->getAll());
                expect($utils->cnpj->getFormatter()->getOptions()->getAll())->toMatchArray($defaultCnpjFormatterOptions->getAll());
                expect($utils->cnpj->getGenerator()->getOptions()->getAll())->toMatchArray($defaultCnpjGeneratorOptions->getAll());
                expect($utils->cnpj->getValidator()->getOptions()->getAll())->toMatchArray($defaultCnpjValidatorOptions->getAll());
            });
        });

        describe('when called with arguments', function () {
            it("configures CPF's formatter and generator from arrays", function () {
                $cpfFormatterOptions = [
                    'hidden' => true,
                    'hiddenKey' => '#',
                    'hiddenStart' => 8,
                    'hiddenEnd' => 10,
                    'dotKey' => '_',
                    'dashKey' => ' dv ',
                    'encode' => false,
                    'onFail' => function () {
                        return '1234567890';
                    },
                ];
                $cpfGeneratorOptions = ['format' => true, 'prefix' => '12345678'];

                $utils = new BrUtils(
                    cpf: [
                        'formatter' => $cpfFormatterOptions,
                        'generator' => $cpfGeneratorOptions,
                    ],
                );

                expect($utils->cpf->getFormatter()->getOptions()->getAll())->toMatchArray($cpfFormatterOptions);
                expect($utils->cpf->getGenerator()->getOptions()->getAll())->toMatchArray($cpfGeneratorOptions);
            });

            it("configures CNPJ's formatter, generator, and validator from arrays", function () {
                $cnpjFormatterOptions = ['slashKey' => '|'];
                $cnpjGeneratorOptions = ['format' => true, 'prefix' => '12345'];
                $cnpjValidatorOptions = ['type' => CnpjValidationType::Numeric, 'caseSensitive' => false];

                $utils = new BrUtils(
                    cnpj: [
                        'formatter' => $cnpjFormatterOptions,
                        'generator' => $cnpjGeneratorOptions,
                        'validator' => $cnpjValidatorOptions,
                    ],
                );

                expect($utils->cnpj->getFormatter()->getOptions()->getAll())->toMatchArray($cnpjFormatterOptions);
                expect($utils->cnpj->getGenerator()->getOptions()->getAll())->toMatchArray($cnpjGeneratorOptions);
                expect($utils->cnpj->getValidator()->getOptions()->getAll())->toMatchArray($cnpjValidatorOptions);
            });

            it('uses provided options instances directly', function () {
                $cpfFormatterOptions = new CpfFormatterOptions();
                $cpfGeneratorOptions = new CpfGeneratorOptions();
                $cnpjFormatterOptions = new CnpjFormatterOptions();
                $cnpjGeneratorOptions = new CnpjGeneratorOptions();
                $cnpjValidatorOptions = new CnpjValidatorOptions();

                $utils = new BrUtils(
                    cpf: [
                        'formatter' => $cpfFormatterOptions,
                        'generator' => $cpfGeneratorOptions,
                    ],
                    cnpj: [
                        'formatter' => $cnpjFormatterOptions,
                        'generator' => $cnpjGeneratorOptions,
                        'validator' => $cnpjValidatorOptions,
                    ],
                );

                expect($utils->cpf->getFormatter()->getOptions())->toBe($cpfFormatterOptions);
                expect($utils->cpf->getGenerator()->getOptions())->toBe($cpfGeneratorOptions);
                expect($utils->cnpj->getFormatter()->getOptions())->toBe($cnpjFormatterOptions);
                expect($utils->cnpj->getGenerator()->getOptions())->toBe($cnpjGeneratorOptions);
                expect($utils->cnpj->getValidator()->getOptions())->toBe($cnpjValidatorOptions);
            });

            it('mutates shared options instances and affects later calls', function () {
                $cpfFormatterOptions = new CpfFormatterOptions();
                $cpfGeneratorOptions = new CpfGeneratorOptions();
                $cnpjFormatterOptions = new CnpjFormatterOptions();
                $utils = new BrUtils(
                    cpf: [
                        'formatter' => $cpfFormatterOptions,
                        'generator' => $cpfGeneratorOptions,
                    ],
                    cnpj: ['formatter' => $cnpjFormatterOptions],
                );

                $cpfFormatterOptions->dashKey = '|';
                $cpfGeneratorOptions->format = true;
                $cnpjFormatterOptions->dashKey = '|';

                expect($utils->cpf->getFormatter()->getOptions()->getAll())->toMatchArray([
                    'dashKey' => '|',
                ]);
                expect($utils->cpf->getGenerator()->getOptions()->getAll())->toMatchArray([
                    'format' => true,
                ]);
                expect($utils->cnpj->getFormatter()->getOptions()->getAll())->toMatchArray([
                    'dashKey' => '|',
                ]);
            });
        });

        describe('when called with invalid options', function () {
            it('throws CPF formatter exceptions for invalid formatter options', function () {
                expect(function () {
                    new BrUtils(cpf: ['formatter' => ['hiddenStart' => -1]]);
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class);

                expect(function () {
                    new BrUtils(cpf: ['formatter' => ['dashKey' => "\u{00e5}"]]);
                })->toThrow(CpfFormatterOptionsForbiddenKeyCharacterException::class);

                expect(function () {
                    new BrUtils(cpf: ['formatter' => ['dashKey' => 123]]);
                })->toThrow(CpfFormatterOptionsTypeError::class);
            });

            it('throws CPF generator exceptions for invalid generator options', function () {
                expect(function () {
                    new BrUtils(cpf: ['generator' => ['prefix' => '000000000']]);
                })->toThrow(CpfGeneratorOptionPrefixInvalidException::class);

                expect(function () {
                    new BrUtils(cpf: ['generator' => ['prefix' => 123]]);
                })->toThrow(CpfGeneratorOptionsTypeError::class);
            });

            it('throws CNPJ formatter exceptions for invalid formatter options', function () {
                expect(function () {
                    new BrUtils(cnpj: ['formatter' => ['hiddenStart' => -1]]);
                })->toThrow(CnpjFormatterOptionsHiddenRangeInvalidException::class);

                expect(function () {
                    new BrUtils(cnpj: ['formatter' => ['dashKey' => "\u{00e5}"]]);
                })->toThrow(CnpjFormatterOptionsForbiddenKeyCharacterException::class);
            });

            it('throws CNPJ generator exceptions for invalid generator options', function () {
                expect(function () {
                    new BrUtils(cnpj: ['generator' => ['prefix' => '00000000']]);
                })->toThrow(CnpjGeneratorOptionPrefixInvalidException::class);

                expect(function () {
                    new BrUtils(cnpj: ['generator' => ['type' => 'invalid']]);
                })->toThrow(CnpjGeneratorOptionTypeInvalidException::class);

                expect(function () {
                    new BrUtils(cnpj: ['generator' => ['prefix' => 123]]);
                })->toThrow(CnpjGeneratorOptionsTypeError::class);
            });

            it('throws CNPJ validator exceptions for invalid validator options', function () {
                expect(function () {
                    new BrUtils(cnpj: ['validator' => ['type' => 'invalid']]);
                })->toThrow(CnpjValidatorOptionTypeInvalidException::class);
            });
        });
    });

    describe('resources accessors', function () {
        it('returns the `CpfUtils instance', function () {
            $utils = new BrUtils();

            expect($utils->cpf)->toBeInstanceOf(CpfUtils::class);
        });

        it('returns the `CpfFormatter` instance', function () {
            $utils = new BrUtils();

            expect($utils->cpf->getFormatter())->toBeInstanceOf(CpfFormatter::class);
        });

        it('returns the `CpfGenerator` instance', function () {
            $utils = new BrUtils();

            expect($utils->cpf->getGenerator())->toBeInstanceOf(CpfGenerator::class);
        });

        it('returns the `CpfValidator` instance', function () {
            $utils = new BrUtils();

            expect($utils->cpf->getValidator())->toBeInstanceOf(CpfValidator::class);
        });

        it('returns the `CnpjUtils instance', function () {
            $utils = new BrUtils();

            expect($utils->cnpj)->toBeInstanceOf(CnpjUtils::class);
        });

        it('returns the `CnpjFormatter` instance', function () {
            $utils = new BrUtils();

            expect($utils->cnpj->getFormatter())->toBeInstanceOf(CnpjFormatter::class);
        });

        it('returns the `CnpjGenerator` instance', function () {
            $utils = new BrUtils();

            expect($utils->cnpj->getGenerator())->toBeInstanceOf(CnpjGenerator::class);
        });

        it('returns the `CnpjValidator` instance', function () {
            $utils = new BrUtils();

            expect($utils->cnpj->getValidator())->toBeInstanceOf(CnpjValidator::class);
        });
    });

    describe('CPF utils', function () {
        describe('`format` method', function () {
            /**
             * @param string|list<string> $cpf
             * @param ?string $dotKey
             * @param ?string $dashKey
             */
            $formatWithNamedOptionsInConstructor = function ($cpf, $dotKey = null, $dashKey = null): string {
                $utils = new BrUtils(cpf: ['formatter' => compact('dotKey', 'dashKey')]);

                return $utils->cpf->format($cpf);
            };

            /**
             * @param string|list<string> $cpf
             * @param ?string $dotKey
             * @param ?string $dashKey
             */
            $formatWithFormatterOptionsInConstructor = function ($cpf, $dotKey = null, $dashKey = null): string {
                $options = new CpfFormatterOptions(dotKey: $dotKey, dashKey: $dashKey);
                $utils = new BrUtils(cpf: ['formatter' => $options]);

                return $utils->cpf->format($cpf);
            };

            /**
             * @param string|list<string> $cpf
             * @param ?string $dotKey
             * @param ?string $dashKey
             */
            $formatWithNamedOptionsInMethod = function ($cpf, $dotKey = null, $dashKey = null): string {
                $utils = new BrUtils();

                return $utils->cpf->format($cpf, dotKey: $dotKey, dashKey: $dashKey);
            };

            /**
             * @param string|list<string> $cpf
             * @param ?string $dotKey
             * @param ?string $dashKey
             */
            $formatWithFormatterOptionsInMethod = function ($cpf, $dotKey = null, $dashKey = null): string {
                $utils = new BrUtils();
                $options = new CpfFormatterOptions(dotKey: $dotKey, dashKey: $dashKey);

                return $utils->cpf->format($cpf, $options);
            };

            /**
             * @param string|list<string> $cpf
             * @param ?string $dotKey
             * @param ?string $dashKey
             */
            $formatWithOptionsArrayInMethod = function ($cpf, $dotKey = null, $dashKey = null): string {
                $utils = new BrUtils();

                return $utils->cpf->format($cpf, compact('dotKey', 'dashKey'));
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
                        $input = '80976511061';
                        $formatter = new CpfFormatter();

                        $result = $format($input);

                        expect($result)->toBe($formatter->format($input));
                    });

                    it('forwards formatting options', function () use ($format) {
                        $input = '80976511061';
                        $dotKey = '_';
                        $dashKey = ' dv ';

                        $result = $format($input, $dotKey, $dashKey);

                        expect($result)->toBe("809_765_110 dv 61");
                    });
                });
            }

            it('applies constructor formatter defaults when method options are omitted', function () {
                $utils = new BrUtils(
                    cpf: [
                        'formatter' => [
                            'hidden' => true,
                            'hiddenKey' => '#',
                        ],
                    ],
                );

                $result = $utils->cpf->format('80976511061');

                expect($result)->toBe('809.###.###-##');
            });

            it('formats a list of strings', function () {
                $utils = new BrUtils();

                $result = $utils->cpf->format(['809', '765', '110', '61']);

                expect($result)->toBe('809.765.110-61');
            });

            it('throws CpfFormatterInputTypeError when input is invalid type', function () {
                $utils = new BrUtils();

                expect(fn () => $utils->cpf->format(12345))->toThrow(CpfFormatterInputTypeError::class);
            });
        });

        describe('`generate` method', function () {
            /**
             * @param ?bool $format
             * @param ?string $prefix
             */
            $generateWithNamedOptionsInConstructor = function ($format = null, $prefix = null): string {
                $utils = new BrUtils(cpf: ['generator' => compact('format', 'prefix')]);

                return $utils->cpf->generate();
            };

            /**
             * @param ?bool $format
             * @param ?string $prefix
             */
            $generateWithGeneratorOptionsInConstructor = function ($format = null, $prefix = null): string {
                $options = new CpfGeneratorOptions(format: $format, prefix: $prefix);
                $utils = new BrUtils(cpf: ['generator' => $options]);

                return $utils->cpf->generate();
            };

            /**
             * @param ?bool $format
             * @param ?string $prefix
             */
            $generateWithNamedOptionsInMethod = function ($format = null, $prefix = null): string {
                $utils = new BrUtils();

                return $utils->cpf->generate(format: $format, prefix: $prefix);
            };

            /**
             * @param ?bool $format
             * @param ?string $prefix
             */
            $generateWithGeneratorOptionsInMethod = function ($format = null, $prefix = null): string {
                $utils = new BrUtils();
                $options = new CpfGeneratorOptions(format: $format, prefix: $prefix);

                return $utils->cpf->generate($options);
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
                $utils = new BrUtils(
                    cpf: [
                        'generator' => [
                            'format' => true,
                            'prefix' => '123456789',
                        ],
                    ],
                );

                $result = $utils->cpf->generate();

                expect($result)->toBe('123.456.789-09');
            });

            it('does not mutate instance defaults when applying per-call options', function () {
                $utils = new BrUtils(cpf: ['generator' => ['format' => true]]);

                $result = $utils->cpf->generate(format: false);

                expect($result)->toMatch('/^\d{11}$/');
                expect($utils->cpf->generate())->toMatch('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/');
            });
        });

        describe('`isValid` method', function () {
            it('matches `CpfValidator::isValid` behavior', function () {
                $input = '11144477735';
                $utils = new BrUtils();
                $validator = new CpfValidator();

                $result = $utils->cpf->isValid($input);

                expect($result)->toBe($validator->isValid($input));
            });

            it('validates formatted and unformatted CPF strings', function () {
                $utils = new BrUtils();

                expect($utils->cpf->isValid('11144477735'))->toBeTrue();
                expect($utils->cpf->isValid('111.444.777-35'))->toBeTrue();
                expect($utils->cpf->isValid(['111', '444', '777', '35']))->toBeTrue();
            });

            it('returns false for invalid CPF strings', function () {
                $utils = new BrUtils();

                expect($utils->cpf->isValid('11144477736'))->toBeFalse();
                expect($utils->cpf->isValid('11111111111'))->toBeFalse();
                expect($utils->cpf->isValid('123'))->toBeFalse();
            });

            it('throws CpfValidatorInputTypeError when input is invalid type', function () {
                $utils = new BrUtils();

                expect(fn () => $utils->cpf->isValid(11144477735))->toThrow(CpfValidatorInputTypeError::class);
            });
        });
    });

    describe('CNPJ utils', function () {
        describe('`format` method', function () {
            /**
             * @param string|list<string> $cnpj
             * @param ?string $slashKey
             */
            $formatWithNamedOptionsInConstructor = function ($cnpj, $slashKey = null): string {
                $utils = new BrUtils(cnpj: ['formatter' => ['slashKey' => $slashKey]]);

                return $utils->cnpj->format($cnpj);
            };

            /**
             * @param string|list<string> $cnpj
             * @param ?string $slashKey
             */
            $formatWithFormatterOptionsInConstructor = function (string $cnpj, $slashKey = null): string {
                $options = new CnpjFormatterOptions(slashKey: $slashKey);
                $utils = new BrUtils(cnpj: ['formatter' => $options]);

                return $utils->cnpj->format($cnpj);
            };

            /**
             * @param string|list<string> $cnpj
             * @param ?string $slashKey
             */
            $formatWithNamedOptionsInMethod = function (string $cnpj, $slashKey = null): string {
                $utils = new BrUtils();

                return $utils->cnpj->format($cnpj, slashKey: $slashKey);
            };

            /**
             * @param string|list<string> $cnpj
             * @param ?string $slashKey
             */
            $formatWithFormatterOptionsInMethod = function (string $cnpj, $slashKey = null): string {
                $utils = new BrUtils();
                $options = new CnpjFormatterOptions(slashKey: $slashKey);

                return $utils->cnpj->format($cnpj, $options);
            };

            $formatContexts = [
                ['when options are passed to constructor as an array', $formatWithNamedOptionsInConstructor],
                ['when options are passed to constructor as a `CnpjFormatterOptions` instance', $formatWithFormatterOptionsInConstructor],
                ['when options are passed to the method as named arguments', $formatWithNamedOptionsInMethod],
                ['when options are passed to the method as a `CnpjFormatterOptions` instance', $formatWithFormatterOptionsInMethod],
            ];

            foreach ($formatContexts as $formatContext) {
                [$description, $format] = $formatContext;

                describe($description, function () use ($format) {
                    it('matches `CnpjFormatter::format` behavior', function () use ($format) {
                        $input = '91415732000793';
                        $formatter = new CnpjFormatter();

                        $result = $format($input);

                        expect($result)->toBe($formatter->format($input));
                    });

                    it('forwards formatting options', function () use ($format) {
                        $input = '01ABC234000X56';
                        $slashKey = '|';

                        $result = $format($input, $slashKey);

                        expect($result)->toBe("01.ABC.234{$slashKey}000X-56");
                    });
                });
            }

            it('applies constructor formatter defaults when method options are omitted', function () {
                $utils = new BrUtils(
                    cnpj: [
                        'formatter' => [
                            'hidden' => true,
                            'hiddenKey' => '#',
                        ],
                    ],
                );

                $result = $utils->cnpj->format('12ABC34500DE99');

                expect($result)->toContain('#');
            });
        });

        describe('`generate` method', function () {
            /**
             * @param ?bool $format
             * @param ?string $prefix
             * @param ?CnpjGenerationType $type
             */
            $generateWithNamedOptionsInConstructor = function ($format = null, $prefix = null, $type = null): string {
                $utils = new BrUtils(cnpj: ['generator' => compact('format', 'prefix', 'type')]);

                return $utils->cnpj->generate();
            };

            /**
             * @param ?bool $format
             * @param ?string $prefix
             * @param ?CnpjGenerationType $type
             */
            $generateWithGeneratorOptionsInConstructor = function ($format = null, $prefix = null, $type = null): string {
                $options = new CnpjGeneratorOptions(format: $format, prefix: $prefix, type: $type);
                $utils = new BrUtils(cnpj: ['generator' => $options]);

                return $utils->cnpj->generate();
            };

            /**
             * @param ?bool $format
             * @param ?string $prefix
             * @param ?CnpjGenerationType $type
             */
            $generateWithNamedOptionsInMethod = function ($format = null, $prefix = null, $type = null): string {
                $utils = new BrUtils();

                return $utils->cnpj->generate(format: $format, prefix: $prefix, type: $type);
            };

            /**
             * @param ?bool $format
             * @param ?string $prefix
             * @param ?CnpjGenerationType $type
             */
            $generateWithGeneratorOptionsInMethod = function ($format = null, $prefix = null, $type = null): string {
                $utils = new BrUtils();
                $options = new CnpjGeneratorOptions(format: $format, prefix: $prefix, type: $type);

                return $utils->cnpj->generate($options);
            };

            $generateContexts = [
                ['when options are passed to constructor as an array', $generateWithNamedOptionsInConstructor],
                ['when options are passed to constructor as a `CnpjGeneratorOptions` instance', $generateWithGeneratorOptionsInConstructor],
                ['when options are passed to the method as named arguments', $generateWithNamedOptionsInMethod],
                ['when options are passed to the method as a `CnpjGeneratorOptions` instance', $generateWithGeneratorOptionsInMethod],
            ];

            foreach ($generateContexts as $generateContext) {
                [$description, $generate] = $generateContext;

                describe($description, function () use ($generate) {
                    it('matches `CnpjGenerator::generate` behavior', function () use ($generate) {
                        $generator = new CnpjGenerator();

                        $result = $generate();

                        expect($result)->toMatch('/^[0-9A-Z]{14}$/');
                        expect(strlen($result))->toBe(strlen($generator->generate()));
                    });

                    it('forwards generation options', function () use ($generate) {
                        $options = [
                            'format' => true,
                            'prefix' => '12345',
                            'type' => CnpjGenerationType::Numeric,
                        ];

                        $result = $generate(...$options);

                        expect($result)->toMatch('/^12\.345\.\d{3}\/\d{4}-\d{2}$/');
                    });

                    it('returns a deterministic CNPJ for a full 12-character prefix', function () use ($generate) {
                        $prefix = '123456780009';
                        $results = [];

                        for ($i = 0; $i < 20; $i++) {
                            $results[] = $generate(prefix: $prefix);
                        }

                        $uniqueValues = array_unique($results);

                        expect($uniqueValues)->toHaveCount(1);
                    });
                });
            }
        });

        describe('`isValid` method', function () {
            /**
             * @param string|list<string> $cnpj
             * @param ?CnpjValidationType $type
             * @param ?bool $caseSensitive
             */
            $isValidWithNamedOptionsInConstructor = function (string $cnpj, $type = null, $caseSensitive = null): bool {
                $utils = new BrUtils(cnpj: ['validator' => compact('type', 'caseSensitive')]);

                return $utils->cnpj->isValid($cnpj);
            };

            /**
             * @param string|list<string> $cnpj
             * @param ?CnpjValidationType $type
             * @param ?bool $caseSensitive
             */
            $isValidWithValidatorOptionsInConstructor = function (string $cnpj, $type = null, $caseSensitive = null): bool {
                $options = new CnpjValidatorOptions(type: $type, caseSensitive: $caseSensitive);
                $utils = new BrUtils(cnpj: ['validator' => $options]);

                return $utils->cnpj->isValid($cnpj);
            };

            /**
             * @param string|list<string> $cnpj
             * @param ?CnpjValidationType $type
             * @param ?bool $caseSensitive
             */
            $isValidWithNamedOptionsInMethod = function (string $cnpj, $type = null, $caseSensitive = null): bool {
                $utils = new BrUtils();

                return $utils->cnpj->isValid($cnpj, type: $type, caseSensitive: $caseSensitive);
            };

            /**
             * @param string|list<string> $cnpj
             * @param ?CnpjValidationType $type
             * @param ?bool $caseSensitive
             */
            $isValidWithValidatorOptionsInMethod = function (string $cnpj, $type = null, $caseSensitive = null): bool {
                $utils = new BrUtils();
                $options = new CnpjValidatorOptions(type: $type, caseSensitive: $caseSensitive);

                return $utils->cnpj->isValid($cnpj, $options);
            };

            $isValidContexts = [
                ['when options are passed to constructor as an array', $isValidWithNamedOptionsInConstructor],
                ['when options are passed to constructor as a `CnpjValidatorOptions` instance', $isValidWithValidatorOptionsInConstructor],
                ['when options are passed to the method as named arguments', $isValidWithNamedOptionsInMethod],
                ['when options are passed to the method as a `CnpjValidatorOptions` instance', $isValidWithValidatorOptionsInMethod],
            ];

            foreach ($isValidContexts as $isValidContext) {
                [$description, $isValid] = $isValidContext;

                describe($description, function () use ($isValid) {
                    it('matches `CnpjValidator::isValid` behavior', function () use ($isValid) {
                        $input = '91415732000793';
                        $validator = new CnpjValidator();

                        $result = $isValid($input);

                        expect($result)->toBe($validator->isValid($input));
                    });

                    it('forwards validation options', function () use ($isValid) {
                        $input = '1QB5UKALPYFP59';

                        $result = $isValid($input, CnpjValidationType::Numeric);
                        expect($result)->toBeFalse();

                        $result = $isValid($input, CnpjValidationType::Alphanumeric);
                        expect($result)->toBeTrue();
                    });

                    it('validates formatted and unformatted CNPJ strings', function () use ($isValid) {
                        $result = $isValid('1QB5UKALPYFP59');
                        expect($result)->toBeTrue();

                        $result = $isValid('1QB5.UKAL.PYF/P59');
                        expect($result)->toBeTrue();

                        $result = $isValid('AB123CDE0001555');
                        expect($result)->toBeFalse();
                    });
                });
            }
        });
    });
});
