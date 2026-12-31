<?php

declare(strict_types=1);

namespace Lacus\CpfUtils\Tests;

use function Lacus\CpfUtils\cpf_gen;

use Lacus\CpfUtils\Tests\Utils\CpfGeneratorTestCases;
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
