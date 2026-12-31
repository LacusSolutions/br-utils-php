<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Legacy\Cpf;

use function Lacus\BrUtils\Cpf\cpf_gen;

use Lacus\BrUtils\Tests\Legacy\Utils\CpfGeneratorTestCases;
use PHPUnit\Framework\TestCase;

class CpfGeneratorFunctionTest extends TestCase
{
    use CpfGeneratorTestCases;

    protected function generate(
        ?bool $format = null,
        ?string $prefix = null,
    ): string {
        return cpf_gen(
            $format,
            $prefix,
        );
    }
}
