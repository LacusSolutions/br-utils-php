<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Closure;
use Lacus\BrUtils\Commons\HtmlUtils;
use Lacus\BrUtils\Commons\UrlUtils;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputLengthException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;

/**
 * Formatter for CPF (Cadastro de Pessoas Físicas) identifiers. It normalizes
 * and optionally masks, HTML-escapes, or URL-encodes 11-digit CPF input. Accepts
 * a string or array of strings; non-numeric characters are stripped. Invalid
 * input type is handled by throwing; invalid length is handled via the
 * configured `onFail` callback instead of throwing.
 */
class CpfFormatter
{
    /**
     * The default options used by this formatter instance.
     */
    private readonly CpfFormatterOptions $options;

    /**
     * Creates a new `CpfFormatter` with optional default options.
     *
     * Default options apply to every call to `format` unless overridden by the
     * per-call `options` argument. Options control masking, HTML escaping, URL
     * encoding, and the callback used when formatting fails.
     *
     * When `$options` is a `CpfFormatterOptions` instance, that instance is used
     * directly (no copy is created). Mutating it later (e.g. via the
     * `getOptions` return value or the original reference) affects future
     * `format` calls that do not pass per-call options. When no options instance
     * is passed, a new `CpfFormatterOptions` instance is created from the named
     * option parameters.
     *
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
     * @throws CpfFormatterOptionsTypeError If any option has an invalid type.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any key
     *   option contains a disallowed character.
     */
    public function __construct(
        ?CpfFormatterOptions $options = null,
        mixed $hidden = null,
        mixed $hiddenKey = null,
        mixed $hiddenStart = null,
        mixed $hiddenEnd = null,
        mixed $dotKey = null,
        mixed $dashKey = null,
        mixed $escape = null,
        mixed $encode = null,
        mixed $onFail = null,
    ) {
        $this->options = $options instanceof CpfFormatterOptions
            ? $options
            : new CpfFormatterOptions(
                hidden: $hidden,
                hiddenKey: $hiddenKey,
                hiddenStart: $hiddenStart,
                hiddenEnd: $hiddenEnd,
                dotKey: $dotKey,
                dashKey: $dashKey,
                escape: $escape,
                encode: $encode,
                onFail: $onFail,
                overrides: [$options],
            );
    }

    /**
     * Returns the default options used by this formatter when per-call options
     * are not provided.
     *
     * The returned object is the same instance used internally; mutating it (e.g.
     * via property assignment on `CpfFormatterOptions`) affects future `format`
     * calls that do not pass `options`.
     */
    public function getOptions(): CpfFormatterOptions
    {
        return $this->options;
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
     *     onFail?: (Closure(mixed, CpfFormatterException): string)|null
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
     *   or `hiddenEnd` are out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any key
     *   option contains a disallowed character.
     * @throws CpfFormatterInputTypeError If the input is not a string or array of strings.
     */
    public function format(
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
        $actualInput = $this->toStringInput($cpfInput);

        $baseOptions = $this->options->getAll();
        $resolvedHiddenStart = $hiddenStart ?? $baseOptions['hiddenStart'];
        $resolvedHiddenEnd = $hiddenEnd ?? $baseOptions['hiddenEnd'];
        $perCallOverrides = [];

        if ($options instanceof CpfFormatterOptions) {
            $perCallOverrides = $options->getAll();
            $resolvedHiddenStart = $perCallOverrides['hiddenStart'];
            $resolvedHiddenEnd = $perCallOverrides['hiddenEnd'];
        } elseif (is_array($options)) {
            $perCallOverrides = $options;

            if (($options['hiddenStart'] ?? null) !== null) {
                $resolvedHiddenStart = $options['hiddenStart'];
            }

            if (($options['hiddenEnd'] ?? null) !== null) {
                $resolvedHiddenEnd = $options['hiddenEnd'];
            }
        } elseif ($options !== null) {
            throw new CpfFormatterOptionsTypeError('options', $options, 'CpfFormatterOptions or array');
        }

        unset($perCallOverrides['hiddenStart'], $perCallOverrides['hiddenEnd']);

        $baseOptions['hiddenStart'] = $resolvedHiddenStart;
        $baseOptions['hiddenEnd'] = $resolvedHiddenEnd;

        $actualOptions = new CpfFormatterOptions(
            ...$baseOptions,
            overrides: [
                [
                    'hidden' => $hidden,
                    'hiddenKey' => $hiddenKey,
                    'dotKey' => $dotKey,
                    'dashKey' => $dashKey,
                    'escape' => $escape,
                    'encode' => $encode,
                    'onFail' => $onFail,
                ],
                $perCallOverrides,
            ],
        );

        $formattedCpf = preg_replace('/[^0-9]/', '', $actualInput) ?? '';

        if (strlen($formattedCpf) !== CpfFormatterOptions::CPF_LENGTH) {
            $exception = new CpfFormatterInputLengthException(
                $cpfInput,
                $formattedCpf,
                CpfFormatterOptions::CPF_LENGTH,
            );

            return ($actualOptions->onFail)($cpfInput, $exception);
        }

        $digits = str_split($formattedCpf);

        if ($actualOptions->hidden) {
            for ($index = $actualOptions->hiddenStart; $index <= $actualOptions->hiddenEnd; $index++) {
                $digits[$index] = $actualOptions->hiddenKey;
            }
        }

        array_splice($digits, 9, 0, [$actualOptions->dashKey]);
        array_splice($digits, 6, 0, [$actualOptions->dotKey]);
        array_splice($digits, 3, 0, [$actualOptions->dotKey]);

        $formattedCpf = implode('', $digits);

        if ($actualOptions->escape) {
            $formattedCpf = HtmlUtils::escape($formattedCpf);
        }

        if ($actualOptions->encode) {
            $formattedCpf = UrlUtils::encodeUriComponent($formattedCpf);
        }

        return $formattedCpf;
    }

    /**
     * Normalizes the input to a string.
     *
     * @param mixed $cpfInput
     *
     * @throws CpfFormatterInputTypeError If the input is not a string or array
     *   of strings.
     */
    private function toStringInput(mixed $cpfInput): string
    {
        if (is_string($cpfInput)) {
            return $cpfInput;
        }

        if (is_array($cpfInput)) {
            $joined = '';

            foreach ($cpfInput as $item) {
                if (!is_string($item)) {
                    throw new CpfFormatterInputTypeError($cpfInput, 'string or string[]');
                }

                $joined .= $item;
            }

            return $joined;
        }

        throw new CpfFormatterInputTypeError($cpfInput, 'string or string[]');
    }
}
