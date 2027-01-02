<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;

/**
 * Helper function to simplify the usage of the {@see CpfGenerator} class.
 *
 * Generates a valid 11-digit CPF (prefix, random numeric body, and computed
 * check digits). With default options the result is unformatted; pass
 * `format: true` for `000.000.000-00` style output.
 *
 * @param ?CpfGeneratorOptions $options
 * @param mixed $format
 * @param mixed $prefix
 *
 * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
 * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
 *   contains an invalid combination of digits.
 */
function cpf_gen(
    ?CpfGeneratorOptions $options = null,
    mixed $format = null,
    mixed $prefix = null,
): string {
    $generator = new CpfGenerator(
        $options,
        $format,
        $prefix,
    );

    return $generator->generate();
}
