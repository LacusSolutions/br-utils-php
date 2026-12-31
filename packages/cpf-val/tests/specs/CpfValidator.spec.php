<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Lacus\BrUtils\Cpf\CpfValidator;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;
use stdClass;

describe('CpfValidator', function () {
    describe('constructor', function () {
        describe('when called', function () {
            it('creates an instance of `CpfValidator`', function () {
                $validator = new CpfValidator();

                expect($validator)->toBeInstanceOf(CpfValidator::class);
            });
        });
    });

    describe('`CPF_LENGTH` constant', function () {
        it('exposes the standard CPF length', function () {
            expect(CpfValidator::CPF_LENGTH)->toBe(11);
        });
    });

    describe('`isValid` method', function () {
        $createInputsSet = function (string $cpf): array {
            $formattedString = preg_replace(
                '/(\d{3})(\d{3})(\d{3})(\d+)/',
                '$1.$2.$3-$4',
                $cpf,
            ) ?? '';

            return [
                'string'           => $cpf,
                'formatted string' => $formattedString,
                'array'            => str_split($cpf),
                'formatted array'  => str_split($formattedString),
                'grouped array'    => preg_split('/[.-]/', $formattedString) ?: [],
            ];
        };

        describe('when given a valid CPF', function () use ($createInputsSet) {
            $inputsSet = $createInputsSet('82911017366');

            foreach ($inputsSet as $type => $input) {
                it("returns `true` for a valid CPF {$type}", function () use ($input) {
                    $result = (new CpfValidator())->isValid($input);

                    expect($result)->toBeTrue();
                });
            }

            it('returns `true` for valid CPF samples', function (string $cpf) {
                $result = (new CpfValidator())->isValid($cpf);

                expect($result)->toBeTrue();
            })->with([
                '82911017366',
                '33528612690',
                '86244870050',
                '22312659077',
                '96215666068',
                '67107095072',
                '48039958008',
                '20954431014',
                '11144477735',
                '12345678909',
                '97705597411',
                '71699299960',
                '35449963599',
                '43571251113',
                '43603425197',
                '61100255346',
                '86845729395',
                '03000443991',
                '74849560822',
                '59980231700',
                '90248115707',
                '82056229145',
                '68988687647',
                '59657429161',
                '04396907656',
                '89702485444',
                '49334640499',
                '89843515200',
                '26627637286',
                '96517650466',
                '81941692249',
                '20838028888',
                '00413864855',
                '79471093112',
                '06897074950',
                '70180285661',
                '51808354451',
                '57541651702',
                '07180937045',
                '01848900392',
                '28917222056',
                '34438615399',
                '46655439680',
                '05928803621',
                '88153164007',
                '92518925988',
                '00377949655',
                '60967893402',
                '37909039140',
                '88407302066',
                '74646326213',
                '07149896065',
                '42752317085',
                '58129750864',
                '17717087600',
            ]);

            it('returns `true` for formatted valid CPF samples', function (string $cpf) {
                $result = (new CpfValidator())->isValid($cpf);

                expect($result)->toBeTrue();
            })->with([
                '499.784.420-90',
                '028.062.110.85',
                '011_258_960_00',
                '779953010-30',
            ]);
        });

        describe('when the length is wrong', function () use ($createInputsSet) {
            $inputsSet = $createInputsSet('8291101736');

            foreach ($inputsSet as $type => $input) {
                it("returns `false` for a CPF {$type} with less than 11 digits", function () use ($input) {
                    $result = (new CpfValidator())->isValid($input);

                    expect($result)->toBeFalse();
                });
            }

            $inputsSet = $createInputsSet('829110173666');

            foreach ($inputsSet as $type => $input) {
                it("returns `false` for a CPF {$type} with more than 11 digits", function () use ($input) {
                    $result = (new CpfValidator())->isValid($input);

                    expect($result)->toBeFalse();
                });
            }

            it('returns `false` for a numeric string of wrong length', function (string $cpf) {
                $result = (new CpfValidator())->isValid($cpf);

                expect($result)->toBeFalse();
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
                '1234567890',
            ]);

            it('returns `false` for an empty array', function () {
                $result = (new CpfValidator())->isValid([]);

                expect($result)->toBeFalse();
            });
        });

        describe('when the check digits are wrong', function () {
            it('returns `false` for invalid CPF samples', function (string $cpf) {
                $result = (new CpfValidator())->isValid($cpf);

                expect($result)->toBeFalse();
            })->with([
                '86244870011',
                '33528612691',
                '12345678901',
                '12345678910',
                '499784420-75',
                '090.871.219-71',
                '081.465.729.10',
                '011_258_960_99',
            ]);

            it('returns `false` for every wrong check digit of a known base', function () {
                $validator = new CpfValidator();
                $base = '177170876';
                $validCheckDigits = '00';

                for ($i = 0; $i < 100; $i++) {
                    $checkDigits = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                    $input = $base . $checkDigits;

                    $result = $validator->isValid($input);

                    expect($result)->toBe($checkDigits === $validCheckDigits);
                }
            });
        });

        describe('when the CPF has all digits the same', function () {
            it('returns `false` for a CPF with all digits the same', function (string $prefix) {
                $validator = new CpfValidator();

                for ($i = 0; $i < 100; $i++) {
                    $input = $prefix . str_pad((string) $i, 2, '0', STR_PAD_LEFT);

                    $result = $validator->isValid($input);

                    expect($result)->toBeFalse();
                }
            })->with([
                '000000000',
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
        });

        describe('when given a non-digit string', function () {
            it('returns `false` for a non-digit string', function (string $cpf) {
                $result = (new CpfValidator())->isValid($cpf);

                expect($result)->toBeFalse();
            })->with([
                '',
                'abc',
                'abc123',
                'true',
                'false',
                'null',
            ]);
        });

        describe('when called with invalid arguments', function () {
            it('does not throw with string input', function () {
                $result = (new CpfValidator())->isValid('12345678901');

                expect($result)->toBeFalse();
            });

            it('does not throw with array of strings input', function () {
                $result = (new CpfValidator())->isValid(['12345678901']);

                expect($result)->toBeFalse();
            });

            it('throws a `CpfValidatorInputTypeError` with `null`', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(null))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got null.');
            });

            it('throws a `CpfValidatorInputTypeError` with integer number', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(42))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got integer number.');
            });

            it('throws a `CpfValidatorInputTypeError` with float number', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(3.14))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got float number.');
            });

            it('throws a `CpfValidatorInputTypeError` with infinity', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(INF))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got Infinity.');
            });

            it('throws a `CpfValidatorInputTypeError` with boolean', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(true))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got boolean.');

                expect(fn () => $validator->isValid(false))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got boolean.');
            });

            it('throws a `CpfValidatorInputTypeError` with object', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(new stdClass()))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got object.');
            });

            it('throws a `CpfValidatorInputTypeError` with closure', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(function () {
                }))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got object.');
            });

            it('throws a `CpfValidatorInputTypeError` with array of numbers', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid([1, 2, 3]))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got number[].');
            });

            it('throws a `CpfValidatorInputTypeError` with mixed array', function () {
                $validator = new CpfValidator();

                expect(fn () => $validator->isValid(['1', 2]))
                    ->toThrow(CpfValidatorInputTypeError::class)
                    ->toThrow('CPF input must be of type string or string[]. Got (number | string)[].');
            });
        });
    });
});
