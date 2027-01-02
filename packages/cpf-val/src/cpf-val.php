<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;

/**
 * Helper function to simplify the usage of the {@link CpfValidator} class.
 *
 * Validates a CPF string or array of strings using a shared default
 * `CpfValidator` instance. CPF validation has no configurable options.
 *
 * @param string|list<string> $cpfInput
 *
 * @throws CpfValidatorInputTypeError If the input is not a string or an
 *     array of strings.
 */
function cpf_val($cpfInput): bool
{
    static $defaultValidator = null;

    if (!$defaultValidator instanceof CpfValidator) {
        $defaultValidator = new CpfValidator();
    }

    return $defaultValidator->isValid($cpfInput);
}
