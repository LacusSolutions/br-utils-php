<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Legacy\Cpf;

use Lacus\BrUtils\Tests\Legacy\Utils\CpfGeneratorTestCases;
use Lacus\CpfFmt\Tests\CpfFormatterTestCases;
use Lacus\CpfVal\Tests\CpfValidatorTestCases;

trait CpfUtilsTestCases
{
    use CpfFormatterTestCases;
    use CpfGeneratorTestCases;
    use CpfValidatorTestCases;
}
