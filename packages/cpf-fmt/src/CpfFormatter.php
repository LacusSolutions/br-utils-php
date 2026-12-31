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
     * A rarely-used 1-length character that is replaced with `hiddenKey` when
     * `hidden` is `true`.
     */
    private const HIDDEN_KEY_PLACEHOLDER = CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS[0];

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
     * `format` calls that do not pass per-call options. When a plain array or
     * nothing is passed, a new `CpfFormatterOptions` instance is created from it.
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
        $hidden = null,
        $hiddenKey = null,
        $hiddenStart = null,
        $hiddenEnd = null,
        $dotKey = null,
        $dashKey = null,
        $escape = null,
        $encode = null,
        $onFail = null,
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
        $actualInput = $this->toStringInput($cpfInput);
        $actualOptions = new CpfFormatterOptions(
            ...$this->options->getAll(),
            overrides: [
                [
                    'hidden' => $hidden,
                    'hiddenKey' => $hiddenKey,
                    'hiddenStart' => $hiddenStart,
                    'hiddenEnd' => $hiddenEnd,
                    'dotKey' => $dotKey,
                    'dashKey' => $dashKey,
                    'escape' => $escape,
                    'encode' => $encode,
                    'onFail' => $onFail,
                ],
                $options ?? [],
            ],
        );

        $formattedCpf = preg_replace('/[^0-9]/', '', $actualInput) ?? '';

        if (mb_strlen($formattedCpf, 'UTF-8') !== CpfFormatterOptions::CPF_LENGTH) {
            $exception = new CpfFormatterInputLengthException(
                $cpfInput,
                $formattedCpf,
                CpfFormatterOptions::CPF_LENGTH,
            );

            return ($actualOptions->onFail)($cpfInput, $exception);
        }

        if ($actualOptions->hidden) {
            $startingPart = mb_substr($formattedCpf, 0, $actualOptions->hiddenStart, 'UTF-8');
            $endingPart = mb_substr($formattedCpf, $actualOptions->hiddenEnd + 1, null, 'UTF-8');
            $hiddenPartLength = $actualOptions->hiddenEnd - $actualOptions->hiddenStart + 1;
            $hiddenPart = str_repeat(self::HIDDEN_KEY_PLACEHOLDER, $hiddenPartLength);

            $formattedCpf = $startingPart . $hiddenPart . $endingPart;
        }

        $formattedCpf =
            mb_substr($formattedCpf, 0, 3, 'UTF-8')
            . $actualOptions->dotKey
            . mb_substr($formattedCpf, 3, 3, 'UTF-8')
            . $actualOptions->dotKey
            . mb_substr($formattedCpf, 6, 3, 'UTF-8')
            . $actualOptions->dashKey
            . mb_substr($formattedCpf, 9, 2, 'UTF-8');
        $formattedCpf = str_replace(
            self::HIDDEN_KEY_PLACEHOLDER,
            $actualOptions->hiddenKey,
            $formattedCpf,
        );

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
