<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Lacus\BrUtils\Commons\SequenceGenerator;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Mockery;
use Mockery\CompositeExpectation;
use RuntimeException;

/*
|--------------------------------------------------------------------------
| Process-isolation specs
|--------------------------------------------------------------------------
|
| These tests use Mockery `alias:` on `SequenceGenerator`, which replaces the
| class for the entire PHP process; `composer test` runs this file in a
| second Pest invocation (group `isolated-process-tests`).
|
| The alias only works before `SequenceGenerator` is autoloaded, so this file
| is kept apart from other `CpfGenerator` specs and must load first within
| its worker/process.
|
| Mocking `CpfCheckDigits` with `overload:` is intentionally avoided: the
| generated overload class does not expose magic methods such as `__get`,
| so reading `->cpf` on the mock would return `null` regardless of the
| expectations attached to it. Forcing the real `CpfCheckDigits` to throw
| on a controlled, invalid sequence keeps the assertion meaningful while
| sidestepping that limitation.
*/

describe('CpfGenerator - process isolation', function () {
    class CpfGeneratorCallsSpy extends CpfGenerator
    {
        public int $callsCount = 0;

        /**
         * @var list<
         *     array{
         *         0: ?CpfGeneratorOptions,
         *         1: mixed,
         *         2: mixed
         *     }
         * >
         */
        public array $callsArguments = [];

        public function generate(
            ?CpfGeneratorOptions $options = null,
            mixed $format = null,
            mixed $prefix = null,
        ): string {
            $this->callsCount++;
            $this->callsArguments[] = func_get_args();

            return parent::generate($options, $format, $prefix);
        }
    }

    function mockSequenceGenerator(string ...$returns): void
    {
        $mockingException = Mockery::mock('alias:' . SequenceGenerator::class)
            ->shouldReceive('generate');

        if (!$mockingException instanceof CompositeExpectation) {
            throw new RuntimeException('Unexpected Mockery expectation type for SequenceGenerator::generate.');
        }

        $mockingException->andReturn(...$returns);
    }

    describe('when `CpfCheckDigits` throws an exception', function () {
        it('retries generation and returns a valid CPF', function () {
            mockSequenceGenerator('111111111', '123456789');

            $generator = new CpfGeneratorCallsSpy();
            $result = $generator->generate();

            expect($result)->toHaveLength(11);
            expect($result)->toStartWith('123456789');
            expect($generator->callsCount)->toBe(2);
        });

        it('uses the same options on retry', function () {
            mockSequenceGenerator('111111', '222333');

            $generator = new CpfGeneratorCallsSpy();
            $result = $generator->generate(
                format: false,
                prefix: '111',
            );

            expect($result)->toHaveLength(11);
            expect($result)->toStartWith('111222333');
            expect($generator->callsArguments)->toBe([
                [null, false, '111'],
                [null, false, '111'],
            ]);
        });

        it('formats the retried CPF when `format` is enabled', function () {
            mockSequenceGenerator('111111', '222333');

            $generator = new CpfGeneratorCallsSpy();
            $result = $generator->generate(
                format: true,
                prefix: '111',
            );

            expect($result)->toHaveLength(14);
            expect($result)->toStartWith('111.222.333-');
            expect($generator->callsArguments)->toBe([
                [null, true, '111'],
                [null, true, '111'],
            ]);
        });
    });
});
