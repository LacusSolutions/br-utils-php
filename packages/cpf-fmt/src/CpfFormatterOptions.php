<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Closure;
use InvalidArgumentException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;

/**
 * Class to store the options for the CPF formatter. This class provides a
 * centralized way to configure how CPF numbers are formatted, including
 * delimiters, hidden digit ranges, HTML escaping, URL encoding, and error
 * handling callbacks.
 *
 * @property bool $hidden
 * @property string $hiddenKey
 * @property int $hiddenStart
 * @property int $hiddenEnd
 * @property string $dotKey
 * @property string $dashKey
 * @property bool $escape
 * @property bool $encode
 * @property Closure(mixed, CpfFormatterException): string $onFail
 */
class CpfFormatterOptions
{
    /**
     * The standard length of a CPF (Cadastro de Pessoas Físicas) identifier
     * (11 digits).
     */
    public const CPF_LENGTH = 11;

    /**
     * Minimum valid index for the hidden range (inclusive). Must be between 0 and
     * CPF_LENGTH - 1.
     */
    private const MIN_HIDDEN_RANGE = 0;

    /**
     * Maximum valid index for the hidden range (inclusive). Must be between 0 and
     * CPF_LENGTH - 1.
     */
    private const MAX_HIDDEN_RANGE = self::CPF_LENGTH - 1;

    /**
     * Default value for the `hidden` option. When `false`, all CPF digits are
     * displayed.
     */
    public const DEFAULT_HIDDEN = false;

    /**
     * Default string used to replace hidden CPF digits.
     */
    public const DEFAULT_HIDDEN_KEY = '*';

    /**
     * Default start index (inclusive) for hiding CPF digits. Digits from this
     * index onwards will be replaced with the `hiddenKey` value.
     */
    public const DEFAULT_HIDDEN_START = 3;

    /**
     * Default end index (inclusive) for hiding CPF digits. Digits up to and
     * including this index will be replaced with the `hiddenKey` value.
     */
    public const DEFAULT_HIDDEN_END = 10;

    /**
     * Default string used as the dot delimiter in formatted CPF. Used to separate
     * the first groups of digits (XXX.XXX.XXX).
     */
    public const DEFAULT_DOT_KEY = '.';

    /**
     * Default string used as the dash delimiter in formatted CPF. Used to
     * separate the first group of digits from the check digits at the end (-XX).
     */
    public const DEFAULT_DASH_KEY = '-';

    /**
     * Default value for the `escape` option. When `false`, HTML special
     * characters are not escaped.
     */
    public const DEFAULT_ESCAPE = false;

    /**
     * Default value for the `encode` option. When `false`, the CPF string is not
     * URL-encoded.
     */
    public const DEFAULT_ENCODE = false;

    /**
     * @var (Closure(mixed, CpfFormatterException): string)|null
     */
    private static ?Closure $defaultOnFailCallback = null;

    /**
     * @return Closure(mixed, CpfFormatterException): string
     */
    public static function getDefaultOnFail(): Closure
    {
        if (self::$defaultOnFailCallback === null) {
            self::$defaultOnFailCallback = static fn (mixed $value, CpfFormatterException $exception): string => '';
        }

        return self::$defaultOnFailCallback;
    }

    /**
     * Characters that are not allowed in key options (`hiddenKey`, `dotKey`,
     * `dashKey`). They are reserved for internal formatting logic.
     *
     * @var list<string>
     */
    public const DISALLOWED_KEY_CHARACTERS = [
        "\u{00e5}",
        "\u{00eb}",
        "\u{00ef}",
        "\u{00f6}",
    ];

    /**
     * @var array{
     *     hidden: bool,
     *     hiddenKey: string,
     *     hiddenStart: int,
     *     hiddenEnd: int,
     *     dotKey: string,
     *     dashKey: string,
     *     escape: bool,
     *     encode: bool,
     *     onFail: Closure(mixed, CpfFormatterException): string
     * }
     */
    private array $options = []; // @phpstan-ignore-line property.defaultValue

    /**
     * Creates a new instance of `CpfFormatterOptions`.
     *
     * Options can be provided as named parameters and/or via the `overrides`
     * list:
     *
     * 1. Named parameters set the base option values.
     * 2. Each entry in `overrides` is an associative array of options or another
     *    `CpfFormatterOptions` instance, merged in order (later entries take
     *    precedence).
     *
     * Option arrays are not accepted directly as individual parameters. To apply
     * an associative array, pass it as an override layer: `new
     * CpfFormatterOptions(overrides: [$values])`. A `CpfFormatterOptions`
     * instance in `overrides` is unpacked via its `getAll()` result.
     *
     * All options are optional and will default to their predefined values if not
     * provided. The `hiddenStart` and `hiddenEnd` options are validated to ensure
     * they are within the valid range [0, CPF_LENGTH - 1] and will be swapped if
     * `hiddenStart > hiddenEnd`.
     *
     * @param mixed $hidden
     * @param mixed $hiddenKey
     * @param mixed $hiddenStart
     * @param mixed $hiddenEnd
     * @param mixed $dotKey
     * @param mixed $dashKey
     * @param mixed $escape
     * @param mixed $encode
     * @param mixed $onFail
     * @param list<CpfFormatterOptions|array<string, mixed>|null>|null $overrides
     *
     * @throws CpfFormatterOptionsTypeError If any option has an invalid type.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any key
     *   option (`hiddenKey`, `dotKey`, `dashKey`) contains a disallowed character.
     */
    public function __construct(
        mixed $hidden = null,
        mixed $hiddenKey = null,
        mixed $hiddenStart = null,
        mixed $hiddenEnd = null,
        mixed $dotKey = null,
        mixed $dashKey = null,
        mixed $escape = null,
        mixed $encode = null,
        mixed $onFail = null,
        ?array $overrides = [],
    ) {
        $this->setHidden($hidden);
        $this->setHiddenKey($hiddenKey);
        $this->setHiddenRange($hiddenStart, $hiddenEnd);
        $this->setDotKey($dotKey);
        $this->setDashKey($dashKey);
        $this->setEscape($escape);
        $this->setEncode($encode);
        $this->setOnFail($onFail);

        $resolvedHiddenStart = $hiddenStart ?? self::DEFAULT_HIDDEN_START;
        $resolvedHiddenEnd = $hiddenEnd ?? self::DEFAULT_HIDDEN_END;
        $pendingOverrides = [];

        foreach (($overrides ?? []) as $override) {
            if ($override === null) {
                continue;
            }

            $values = [];

            if ($override instanceof CpfFormatterOptions) {
                $values = $override->getAll();
            } elseif (is_array($override)) {
                $values = [
                    'hidden' => $override['hidden'] ?? null,
                    'hiddenKey' => $override['hiddenKey'] ?? null,
                    'hiddenStart' => $override['hiddenStart'] ?? null,
                    'hiddenEnd' => $override['hiddenEnd'] ?? null,
                    'dotKey' => $override['dotKey'] ?? null,
                    'dashKey' => $override['dashKey'] ?? null,
                    'escape' => $override['escape'] ?? null,
                    'encode' => $override['encode'] ?? null,
                    'onFail' => $override['onFail'] ?? null,
                ];
            } else {
                continue;
            }

            if (($values['hiddenStart'] ?? null) !== null) {
                $resolvedHiddenStart = $values['hiddenStart'];
            }

            if (($values['hiddenEnd'] ?? null) !== null) {
                $resolvedHiddenEnd = $values['hiddenEnd'];
            }

            unset($values['hiddenStart'], $values['hiddenEnd']);
            $pendingOverrides[] = $values;
        }

        $this->setHiddenRange($resolvedHiddenStart, $resolvedHiddenEnd);

        foreach ($pendingOverrides as $values) {
            $this->set(...$values);
        }
    }

    /**
     * Property-style access to the options.
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'hidden'      => $this->getHidden(),
            'hiddenKey'   => $this->getHiddenKey(),
            'hiddenStart' => $this->getHiddenStart(),
            'hiddenEnd'   => $this->getHiddenEnd(),
            'dotKey'      => $this->getDotKey(),
            'dashKey'     => $this->getDashKey(),
            'escape'      => $this->getEscape(),
            'encode'      => $this->getEncode(),
            'onFail'      => $this->getOnFail(),
            default       => throw new InvalidArgumentException("Unknown property: {$name}"),
        };
    }

    /**
     * Property-style mutation to the options.
     */
    public function __set(string $name, mixed $value): void
    {
        match ($name) {
            'hidden'      => $this->setHidden($value),      // @phpstan-ignore-line argument.type
            'hiddenKey'   => $this->setHiddenKey($value),   // @phpstan-ignore-line method.notFound
            'hiddenStart' => $this->setHiddenStart($value), // @phpstan-ignore-line method.notFound
            'hiddenEnd'   => $this->setHiddenEnd($value),   // @phpstan-ignore-line method.notFound
            'dotKey'      => $this->setDotKey($value),      // @phpstan-ignore-line method.notFound
            'dashKey'     => $this->setDashKey($value),     // @phpstan-ignore-line method.notFound
            'escape'      => $this->setEscape($value),      // @phpstan-ignore-line argument.type
            'encode'      => $this->setEncode($value),      // @phpstan-ignore-line argument.type
            'onFail'      => $this->setOnFail($value),      // @phpstan-ignore-line argument.type
            default       => throw new InvalidArgumentException("Unknown property: {$name}"),
        };
    }

    /**
     * Returns a shallow copy of all current options. This is useful for creating
     * snapshots of the current configuration.
     *
     * @return array{
     *     hidden: bool,
     *     hiddenKey: string,
     *     hiddenStart: int,
     *     hiddenEnd: int,
     *     dotKey: string,
     *     dashKey: string,
     *     escape: bool,
     *     encode: bool,
     *     onFail: Closure(mixed, CpfFormatterException): string
     * }
     */
    public function getAll(): array
    {
        return [...$this->options];
    }

    /**
     * Gets whether hidden digit replacement is enabled. When `true`, digits
     * within the `hiddenStart` to `hiddenEnd` range will be replaced with the
     * `hiddenKey` character.
     */
    private function getHidden(): bool
    {
        return $this->options['hidden'];
    }

    /**
     * Sets whether hidden digit replacement is enabled. When set to `true`, digits
     * within the `hiddenStart` to `hiddenEnd` range will be replaced with the
     * `hiddenKey` character. The value is converted to a boolean, so truthy/falsy
     * values are handled appropriately.
     *
     * @param mixed $value
     */
    private function setHidden(mixed $value): void
    {
        $actualHidden = $value ?? self::DEFAULT_HIDDEN;
        $actualHidden = (bool) $actualHidden;

        $this->options['hidden'] = $actualHidden;
    }

    /**
     * Gets the string used to replace hidden CPF digits. This string is used when
     * `hidden` is `true` to mask digits in the range from `hiddenStart` to
     * `hiddenEnd` (inclusive).
     */
    private function getHiddenKey(): string
    {
        return $this->options['hiddenKey'];
    }

    /**
     * Sets the string used to replace hidden CPF digits. This string is used when
     * `hidden` is `true` to mask digits in the range from `hiddenStart` to
     * `hiddenEnd` (inclusive).
     *
     * @param mixed $value
     *
     * @throws CpfFormatterOptionsTypeError If the value is not a string.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If the value
     *   contains any disallowed key character.
     */
    private function setHiddenKey(mixed $value): void
    {
        $actualHiddenKey = $value ?? self::DEFAULT_HIDDEN_KEY;

        $this->assertIsString('hiddenKey', $actualHiddenKey);
        $this->assertHasAllowedCharacters('hiddenKey', $actualHiddenKey);

        $this->options['hiddenKey'] = $actualHiddenKey;
    }

    /**
     * Gets the start index (inclusive) for hiding CPF digits. This is the first
     * position in the CPF string where digits will be replaced with the
     * `hiddenKey` string when `hidden` is `true`. Must be between `0` and `10`
     * (`CPF_LENGTH - 1`).
     */
    private function getHiddenStart(): int
    {
        return $this->options['hiddenStart'];
    }

    /**
     * Sets the start index (inclusive) for hiding CPF digits. This is the first
     * position in the CPF string where digits will be replaced with the
     * `hiddenKey` when `hidden` is `true`. The value is validated and will be
     * swapped with `hiddenEnd` if necessary to ensure `hiddenStart <= hiddenEnd`.
     *
     * @param mixed $value
     *
     * @throws CpfFormatterOptionsTypeError If the value is not an integer.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     */
    private function setHiddenStart(mixed $value): void
    {
        $this->setHiddenRange($value, $this->options['hiddenEnd']);
    }

    /**
     * Gets the end index (inclusive) for hiding CPF digits. This is the last
     * position in the CPF string where digits will be replaced with the
     * `hiddenKey` string when `hidden` is `true`. Must be between `0` and `10`
     * (`CPF_LENGTH - 1`).
     */
    private function getHiddenEnd(): int
    {
        return $this->options['hiddenEnd'];
    }

    /**
     * Sets the end index (inclusive) for hiding CPF digits. This is the last
     * position in the CPF string where digits will be replaced with the
     * `hiddenKey` when `hidden` is `true`. The value is validated and will be
     * swapped with `hiddenStart` if necessary to ensure `hiddenStart <=
     * hiddenEnd`.
     *
     * @param mixed $value
     *
     * @throws CpfFormatterOptionsTypeError If the value is not an integer.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     */
    private function setHiddenEnd(mixed $value): void
    {
        $this->setHiddenRange($this->options['hiddenStart'], $value);
    }

    /**
     * Gets the string used as the dot delimiter. This string is used to separate
     * the first groups of digits in the formatted CPF (e.g., `"."` in
     * "123.456.789-10").
     */
    private function getDotKey(): string
    {
        return $this->options['dotKey'];
    }

    /**
     * Sets the string used as the dot delimiter. This string is used to separate
     * the first groups of digits in the formatted CPF (e.g., `"."` in
     * `"123.456.789-10"`).
     *
     * @param mixed $value
     *
     * @throws CpfFormatterOptionsTypeError If the value is not a string.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If the value
     *   contains any disallowed key character.
     */
    private function setDotKey(mixed $value): void
    {
        $actualDotKey = $value ?? self::DEFAULT_DOT_KEY;

        $this->assertIsString('dotKey', $actualDotKey);
        $this->assertHasAllowedCharacters('dotKey', $actualDotKey);

        $this->options['dotKey'] = $actualDotKey;
    }

    /**
     * Gets the string used as the dash delimiter. This string is used to separate
     * the check digits at the end in the formatted CPF (e.g., `"-"` in
     * `"123.456.789-10"`).
     */
    private function getDashKey(): string
    {
        return $this->options['dashKey'];
    }

    /**
     * Sets the string used as the dash delimiter. This string is used to separate
     * the check digits at the end in the formatted CPF (e.g., `"-"` in
     * `"123.456.789-10"`).
     *
     * @param mixed $value
     *
     * @throws CpfFormatterOptionsTypeError If the value is not a string.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If the value
     *   contains any disallowed key character.
     */
    private function setDashKey(mixed $value): void
    {
        $actualDashKey = $value ?? self::DEFAULT_DASH_KEY;

        $this->assertIsString('dashKey', $actualDashKey);
        $this->assertHasAllowedCharacters('dashKey', $actualDashKey);

        $this->options['dashKey'] = $actualDashKey;
    }

    /**
     * Gets whether HTML escaping is enabled. When `true`, HTML special characters
     * (like `<`, `>`, `&`, etc.) in the formatted CPF string will be escaped.
     * This is useful when using custom delimiters that may contain HTML
     * characters or when displaying CPF in HTML.
     */
    private function getEscape(): bool
    {
        return $this->options['escape'];
    }

    /**
     * Sets whether HTML escaping is enabled. When set to `true`, HTML special
     * characters (like `<`, `>`, `&`, etc.) in the formatted CPF string will be
     * escaped. This is useful when using custom delimiters that may contain HTML
     * characters or when displaying CPF in HTML. The value is converted to a
     * boolean, so truthy/falsy values are handled appropriately.
     *
     * @param mixed $value
     */
    private function setEscape(mixed $value): void
    {
        $actualEscape = $value ?? self::DEFAULT_ESCAPE;
        $actualEscape = (bool) $actualEscape;

        $this->options['escape'] = $actualEscape;
    }

    /**
     * Gets whether URL encoding is enabled. When `true`, the formatted CPF
     * string will be URL-encoded, making it safe to use in URL query parameters
     * or path segments.
     */
    private function getEncode(): bool
    {
        return $this->options['encode'];
    }

    /**
     * Sets whether URL encoding is enabled. When set to `true`, the formatted
     * CPF string will be URL-encoded, making it safe to use in URL query
     * parameters or path segments. The value is converted to a boolean, so
     * truthy/falsy values are handled appropriately.
     *
     * @param mixed $value
     */
    private function setEncode(mixed $value): void
    {
        $actualEncode = $value ?? self::DEFAULT_ENCODE;
        $actualEncode = (bool) $actualEncode;

        $this->options['encode'] = $actualEncode;
    }

    /**
     * Gets the callback function executed when formatting fails. This function is
     * called when the formatter encounters an error (e.g., invalid input length).
     * It receives the input value and an exception object, and should return a
     * string to use as the fallback output.
     *
     * @return Closure(mixed, CpfFormatterException): string
     */
    private function getOnFail(): Closure
    {
        return $this->options['onFail'];
    }

    /**
     * Sets the callback function executed when formatting fails. This function is
     * called when the formatter encounters an error (e.g., invalid input length).
     * It receives the input value and an exception object, and should return a
     * string to use as the fallback output.
     *
     * @param mixed $value
     *
     * @throws CpfFormatterOptionsTypeError If the value is not a Closure.
     */
    private function setOnFail(mixed $value): void
    {
        $actualOnFail = $value ?? self::getDefaultOnFail();

        $this->assertIsClosure('onFail', $actualOnFail);

        $this->options['onFail'] = $actualOnFail;
    }

    /**
     * Sets the hiddenStart and hiddenEnd options with proper validation and
     * sanitization. This method validates that both indices are integers within
     * the valid range [`0`, `CPF_LENGTH - 1`]. If `hiddenStart > hiddenEnd`, the
     * values are automatically swapped to ensure a valid range. This method is
     * used internally by the `hiddenStart` and `hiddenEnd` setters to maintain
     * consistency.
     *
     * @param mixed $hiddenStart
     * @param mixed $hiddenEnd
     *
     * @throws CpfFormatterOptionsTypeError If either value is not an integer.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     */
    public function setHiddenRange(mixed $hiddenStart, mixed $hiddenEnd): self
    {
        $actualHiddenStart = $hiddenStart ?? self::DEFAULT_HIDDEN_START;
        $actualHiddenEnd = $hiddenEnd ?? self::DEFAULT_HIDDEN_END;

        $this->assertIsInt('hiddenStart', $actualHiddenStart);
        $this->assertIsInt('hiddenEnd', $actualHiddenEnd);
        $this->assertIsBetweenHiddenRangeBounds('hiddenStart', $actualHiddenStart);
        $this->assertIsBetweenHiddenRangeBounds('hiddenEnd', $actualHiddenEnd);

        if ($actualHiddenStart > $actualHiddenEnd) {
            [$actualHiddenStart, $actualHiddenEnd] = [$actualHiddenEnd, $actualHiddenStart];
        }

        $this->options['hiddenStart'] = $actualHiddenStart;
        $this->options['hiddenEnd'] = $actualHiddenEnd;

        return $this;
    }

    /**
     * Sets multiple options at once. This method allows you to update multiple
     * options in a single call. Only the provided options are updated; options
     * not included in the object retain their current values.
     *
     * Pass values as named parameters. To apply an associative array, unpack it
     * as named arguments (`$options->set(...$values)`); to copy from another
     * `CpfFormatterOptions` instance, unpack its `getAll()` result
     * (`$options->set(...$other->getAll())`).
     *
     * @param mixed $hidden
     * @param mixed $hiddenKey
     * @param mixed $hiddenStart
     * @param mixed $hiddenEnd
     * @param mixed $dotKey
     * @param mixed $dashKey
     * @param mixed $escape
     * @param mixed $encode
     * @param mixed $onFail
     *
     * @throws CpfFormatterOptionsTypeError If any option has an invalid type.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any key
     *   option (`hiddenKey`, `dotKey`, `dashKey`) contains a disallowed
     *   character.
     */
    public function set(
        mixed $hidden = null,
        mixed $hiddenKey = null,
        mixed $hiddenStart = null,
        mixed $hiddenEnd = null,
        mixed $dotKey = null,
        mixed $dashKey = null,
        mixed $escape = null,
        mixed $encode = null,
        mixed $onFail = null,
    ): self {
        $this->setHidden($hidden ?? $this->getHidden());
        $this->setHiddenKey($hiddenKey ?? $this->getHiddenKey());
        $this->setDotKey($dotKey ?? $this->getDotKey());
        $this->setHiddenRange($hiddenStart ?? $this->getHiddenStart(), $hiddenEnd ?? $this->getHiddenEnd());
        $this->setDashKey($dashKey ?? $this->getDashKey());
        $this->setEscape($escape ?? $this->getEscape());
        $this->setEncode($encode ?? $this->getEncode());
        $this->setOnFail($onFail ?? $this->getOnFail());

        return $this;
    }

    /**
     * Throws if the given value is not a string.
     *
     * @param 'hiddenKey'|'dotKey'|'dashKey' $optionName
     *
     * @phpstan-assert string $value
     *
     * @throws CpfFormatterOptionsTypeError If the option value is not a string.
     */
    private function assertIsString(string $optionName, mixed $value): void
    {
        if (!is_string($value)) {
            throw new CpfFormatterOptionsTypeError($optionName, $value, 'string');
        }
    }

    /**
     * Throws if the given string contains any disallowed key character.
     *
     * @param 'hiddenKey'|'dotKey'|'dashKey' $optionName
     *
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If `value`
     *   contains any character from `DISALLOWED_KEY_CHARACTERS`.
     */
    private function assertHasAllowedCharacters(string $optionName, string $value): void
    {
        $forbiddenChars = self::DISALLOWED_KEY_CHARACTERS;

        foreach ($forbiddenChars as $ch) {
            if (str_contains($value, $ch)) {
                throw new CpfFormatterOptionsForbiddenKeyCharacterException(
                    $optionName,
                    $value,
                    $forbiddenChars,
                );
            }
        }
    }

    /**
     * Throws if the given value is not an integer.
     *
     * @param 'hiddenStart'|'hiddenEnd' $optionName
     *
     * @phpstan-assert int $value
     *
     * @throws CpfFormatterOptionsTypeError If the option value is not an integer.
     */
    private function assertIsInt(string $optionName, mixed $value): void
    {
        if (!is_int($value)) {
            throw new CpfFormatterOptionsTypeError($optionName, $value, 'integer');
        }
    }

    /**
     * Throws if the given value is not between the hidden range bounds.
     *
     * @param 'hiddenStart'|'hiddenEnd' $optionName
     *
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If `hiddenStart`
     *   or `hiddenEnd` are out of valid range.
     */
    private function assertIsBetweenHiddenRangeBounds(string $optionName, int $value): void
    {
        if ($value < self::MIN_HIDDEN_RANGE || $value > self::MAX_HIDDEN_RANGE) {
            throw new CpfFormatterOptionsHiddenRangeInvalidException(
                $optionName,
                $value,
                self::MIN_HIDDEN_RANGE,
                self::MAX_HIDDEN_RANGE,
            );
        }
    }

    /**
     * Throws if the given value is not a Closure.
     *
     * @param 'onFail' $optionName
     *
     * @phpstan-assert Closure $value
     *
     * @throws CpfFormatterOptionsTypeError If the option value is not a Closure.
     */
    private function assertIsClosure(string $optionName, mixed $value): void
    {
        if (!$value instanceof Closure) {
            throw new CpfFormatterOptionsTypeError($optionName, $value, 'function');
        }
    }
}
