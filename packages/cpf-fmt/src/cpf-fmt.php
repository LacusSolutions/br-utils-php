<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Closure;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;

/**
 * The standard length of a CPF (Cadastro de Pessoas Físicas) identifier
 * (11 digits). Matches {@see CpfFormatterOptions::CPF_LENGTH}.
 */
const CPF_LENGTH = 11;

/**
 * Helper function to simplify the usage of the {@see CpfFormatter} class.
 *
 * Formats a CPF string according to the given options. With no options,
 * returns the traditional CPF format (e.g. `123.456.789-10`). Invalid input
 * length is handled by the configured `onFail` callback instead of throwing.
 *
 * @param string|list<string> $cpfInput
 * @param ?CpfFormatterOptions $options
 * @param ?bool $hidden
 * @param ?string $hiddenKey
 * @param ?int $hiddenStart
 * @param ?int $hiddenEnd
 * @param ?string $dotKey
 * @param ?string $dashKey
 * @param ?bool $escape
 * @param ?bool $encode
 * @param ?Closure(mixed, CpfFormatterException): string $onFail
 *
 * @throws \Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError If any option has an invalid type.
 * @throws \Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart` or
 *   `hiddenEnd` are out of valid range.
 * @throws \Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException If any key option
 *   contains a disallowed character.
 * @throws \Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError If the input is not a string or array of
 *   strings.
 */
function cpf_fmt(
    mixed $cpfInput,
    mixed $options = null,
    mixed $hidden = null,
    mixed $hiddenKey = null,
    mixed $hiddenStart = null,
    mixed $hiddenEnd = null,
    mixed $dotKey = null,
    mixed $dashKey = null,
    mixed $escape = null,
    mixed $encode = null,
    mixed $onFail = null,
): string {
    $formatter = new CpfFormatter(
        $options,
        $hidden,
        $hiddenKey,
        $hiddenStart,
        $hiddenEnd,
        $dotKey,
        $dashKey,
        $escape,
        $encode,
        $onFail,
    );

    return $formatter->format($cpfInput);
}
