<?php

declare(strict_types=1);

namespace Lacus\CpfUtils\Tests;

use Lacus\CpfFmt\Tests\CpfFormatterTestCases;
use Lacus\CpfUtils\Tests\Utils\CpfGeneratorTestCases;
use Lacus\CpfUtils\Tests\Utils\CpfValidatorTestCases;

trait CpfUtilsTestCases
{
    use CpfFormatterTestCases;
    use CpfGeneratorTestCases;
    use CpfValidatorTestCases;
}
