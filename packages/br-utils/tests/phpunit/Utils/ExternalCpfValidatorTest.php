<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Legacy\Utils;

use Lacus\CpfGen\Tests\Utils\ExternalCpfValidator;
use PHPUnit\Framework\TestCase;

class ExternalCpfValidatorTest extends TestCase
{
    use ExternalCpfValidator;

    public function testAcceptsValidCpf(): void
    {
        $this->assertTrue($this->isValid('52998224725'));
        $this->assertTrue($this->isValid('529.982.247-25'));
    }

    public function testRejectsInvalidCpf(): void
    {
        $this->assertFalse($this->isValid('52998224724'));
        $this->assertFalse($this->isValid('11111111111'));
        $this->assertFalse($this->isValid('123'));
    }
}
