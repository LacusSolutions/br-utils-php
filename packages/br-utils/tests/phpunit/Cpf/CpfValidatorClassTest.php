<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Legacy\Cpf;

use Lacus\BrUtils\Cpf\CpfValidator;
use Lacus\CpfUtils\Tests\Utils\CpfValidatorTestCases;
use PHPUnit\Framework\TestCase;

class CpfValidatorClassTest extends TestCase
{
    use CpfValidatorTestCases;

    private CpfValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new CpfValidator();
    }

    protected function isValid(string $cpfString): bool
    {
        return $this->validator->isValid($cpfString);
    }
}
