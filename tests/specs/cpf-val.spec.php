<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use function Lacus\BrUtils\Cpf\cpf_val;

use Lacus\BrUtils\Cpf\CpfValidator;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;

describe('cpf_val', function () {
    describe('when called', function () {
        it('matches `CpfValidator::isValid` behavior', function () {
            $input = '11144477735';
            $validator = new CpfValidator();

            $result = cpf_val($input);

            expect($result)->toBe($validator->isValid($input));
        });

        it('returns `true` for a formatted CPF', function () {
            $result = cpf_val('111.444.777-35');

            expect($result)->toBeTrue();
        });

        it('returns `false` for an invalid CPF', function () {
            $result = cpf_val('11144477736');

            expect($result)->toBeFalse();
        });

        it('accepts an array of strings', function () {
            $result = cpf_val(['111', '444', '777', '35']);

            expect($result)->toBeTrue();
        });

        it('returns `false` for repeated digits', function () {
            $result = cpf_val('11111111111');

            expect($result)->toBeFalse();
        });

        it('throws `CpfValidatorInputTypeError` for invalid input type', function () {
            expect(fn () => cpf_val(123))
                ->toThrow(CpfValidatorInputTypeError::class)
                ->toThrow('CPF input must be of type string or string[]. Got integer number.');
        });
    });
});
