<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Closure;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;

/**
 * Utility class for CPF (Cadastro de Pessoas Físicas) operations.
 * Provides a unified interface for formatting, generating, and validating CPF
 * values.
 */
class CpfUtils
{
    private CpfFormatter $formatter;
    private CpfGenerator $generator;
    private CpfValidator $validator;

    /**
     * @param CpfFormatterOptions|array{
     *     hidden?: bool|null,
     *     hiddenKey?: string|null,
     *     hiddenStart?: int|null,
     *     hiddenEnd?: int|null,
     *     dotKey?: string|null,
     *     dashKey?: string|null,
     *     escape?: bool|null,
     *     encode?: bool|null,
     *     onFail?: (Closure(mixed, CpfFormatterException): string)|null,
     * } $formatter
     * @param CpfGeneratorOptions|array{
     *     format?: bool|null,
     *     prefix?: string|null,
     * } $generator
     *
     * @throws CpfFormatterOptionsTypeError If any option has an invalid type.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *     or `hiddenEnd` are out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any key
     *     option contains a disallowed character.
     * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *     contains an invalid combination of digits.
     */
    public function __construct(
        CpfFormatterOptions|array $formatter = [],
        CpfGeneratorOptions|array $generator = [],
    ) {
        $formatterOptions = $formatter instanceof CpfFormatterOptions
            ? $formatter
            : new CpfFormatterOptions(...$formatter);
        $this->formatter = new CpfFormatter($formatterOptions);

        $generatorOptions = $generator instanceof CpfGeneratorOptions
            ? $generator
            : new CpfGeneratorOptions(...$generator);
        $this->generator = new CpfGenerator($generatorOptions);

        $this->validator = new CpfValidator();
    }

    /**
     * Formats a CPF value into a normalized 11-digit string.
     *
     * Input is normalized by stripping non-numeric characters. If the result
     * length is not exactly 11, the configured `onFail` callback is invoked with
     * the original value and an error; its return value is used as the result.
     *
     * When valid, the result may be further transformed according to options:
     *
     * - If `hidden` is `true`, digits between `hiddenStart` and `hiddenEnd`
     *   (inclusive) are replaced with `hiddenKey`.
     * - If `escape` is `true`, HTML special characters are escaped.
     * - If `encode` is `true`, the string is passed through URL encoding (similar to
     *   JavaScript's `encodeURIComponent`).
     *
     * Per-call `options` are merged over the instance default options for this
     * call only; the instance defaults are unchanged.
     *
     * @param string|list<string> $cpfInput
     * @param CpfFormatterOptions|array{
     *     hidden?: bool|null,
     *     hiddenKey?: string|null,
     *     hiddenStart?: int|null,
     *     hiddenEnd?: int|null,
     *     dotKey?: string|null,
     *     dashKey?: string|null,
     *     escape?: bool|null,
     *     encode?: bool|null,
     *     onFail?: (Closure(mixed, CpfFormatterException): string)|null,
     * }|null $options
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
     * @throws CpfFormatterOptionsTypeError If any option has an invalid type.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *     or `hiddenEnd` are out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any key
     *     option contains a disallowed character.
     * @throws CpfFormatterInputTypeError If the input is not a string or array of strings.
     */
    public function format(
        $cpfInput,
        $options = null,
        $hidden = null,
        $hiddenKey = null,
        $hiddenStart = null,
        $hiddenEnd = null,
        $dotKey = null,
        $dashKey = null,
        $escape = null,
        $encode = null,
        $onFail = null,
    ): string {
        return $this->formatter->format(
            $cpfInput,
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
    }

    /**
     * Generates a valid CPF value.
     *
     * Builds an 11-digit CPF from the configured prefix (if any), a random
     * sequence of numeric digits, and two computed check digits. If formatting
     * is enabled, the result is returned as `000.000.000-00`.
     *
     * Per-call `options` are merged over the instance default options for this
     * call only; the instance defaults are unchanged.
     *
     * @param ?CpfGeneratorOptions $options
     * @param ?bool $format
     * @param ?string $prefix
     *
     * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *     contains an invalid combination of digits.
     */
    public function generate(
        ?CpfGeneratorOptions $options = null,
        $format = null,
        $prefix = null,
    ): string {
        return $this->generator->generate(
            $options,
            $format,
            $prefix,
        );
    }

    /**
     * Validates a CPF input.
     *
     * @param string|list<string> $cpfInput
     *
     * @throws CpfValidatorInputTypeError If the input is not a string or an
     *     array of strings.
     */
    public function isValid(
        $cpfInput,
    ): bool {
        return $this->validator->isValid($cpfInput);
    }

    /**
     * Returns the formatter instance used by the utils instance.
     */
    public function getFormatter(): CpfFormatter
    {
        return $this->formatter;
    }

    /**
     * Returns the generator instance used by the utils instance.
     */
    public function getGenerator(): CpfGenerator
    {
        return $this->generator;
    }

    /**
     * Returns the validator instance used by the utils instance.
     */
    public function getValidator(): CpfValidator
    {
        return $this->validator;
    }
}
