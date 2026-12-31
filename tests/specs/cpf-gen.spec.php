<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use function Lacus\BrUtils\Cpf\cpf_gen;

use Lacus\BrUtils\Cpf\CpfGeneratorOptions;

describe('cpf_gen', function () {
    describe('when called', function () {
        it('matches CpfGenerator->generate behavior', function () {
            $result = cpf_gen();

            expect($result)->toMatch('/^\d{11}$/');
        });

        it('accepts options and forwards generating behavior', function () {
            $options = [
                'format' => true,
                'prefix' => '12345',
            ];

            expect(cpf_gen(...$options))->toMatch('/^123\.45\d\.\d{3}-\d{2}$/');
        });

        it('accepts a `CpfGeneratorOptions` instance', function () {
            $options = new CpfGeneratorOptions(
                format: true,
                prefix: '123456789',
            );

            expect(cpf_gen($options))->toMatch('/^123\.456\.789-\d{2}$/');
        });
    });
});
