<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use InvalidArgumentException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;
use Throwable;

/**
 * Class to store the options for the CPF generator. This class provides a
 * centralized way to configure how CPF digits are generated, including partial
 * start string and formatting.
 *
 * @property bool $format
 * @property string $prefix
 */
class CpfGeneratorOptions
{
    /**
     * The standard length of a CPF (Cadastro de Pessoa Física) identifier (11
     * digits).
     */
    public const CPF_LENGTH = 11;

    /**
     * Maximum length of the prefix of a CPF.
     */
    public const CPF_PREFIX_MAX_LENGTH = self::CPF_LENGTH - 2;

    private const CPF_BASE_ID_LENGTH = 9;
    private const CPF_BASE_ID_LAST_INDEX = self::CPF_BASE_ID_LENGTH - 1;
    private const ZEROED_CPF_BASE_ID = '000000000';

    /**
     * Default value for the `format` option. When `true`, the generated CPF
     * string will have the standard formatting (`000.000.000-00`).
     */
    public const DEFAULT_FORMAT = false;

    /**
     * Default string used as the initial string of the generated CPF.
     */
    public const DEFAULT_PREFIX = '';

    /**
     * @var array{
     *     format: bool,
     *     prefix: string,
     * }
     */
    private array $options = []; // @phpstan-ignore-line property.defaultValue

    /**
     * Creates a new instance of `CpfGeneratorOptions`.
     *
     * Options can be provided in multiple ways:
     *
     * 1. As a single options object or another `CpfGeneratorOptions` instance.
     * 2. As multiple override objects that are merged in order (later overrides take
     *    precedence)
     *
     * All options are optional and will default to their predefined values if not
     * provided.
     *
     * @param mixed $format
     * @param mixed $prefix
     * @param list<CpfGeneratorOptions|array<string, mixed>|null>|null $overrides
     *
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *   contains an invalid combination of digits.
     * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
     */
    public function __construct(
        mixed $format = null,
        mixed $prefix = null,
        ?array $overrides = [],
    ) {
        $this->setFormat($format);
        $this->setPrefix($prefix);

        foreach (($overrides ?? []) as $override) {
            if ($override === null) {
                continue;
            }

            if ($override instanceof CpfGeneratorOptions) {
                $this->set(...$override->getAll());
            } elseif (is_array($override)) {
                $this->set(
                    format: $override['format'] ?? null,
                    prefix: $override['prefix'] ?? null,
                );
            }
        }
    }

    /**
     * Property-style access to the options.
     *
     * @throws InvalidArgumentException If the property name is unknown.
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'format' => $this->getFormat(),
            'prefix' => $this->getPrefix(),
            default  => throw new InvalidArgumentException("Unknown property: {$name}"),
        };
    }

    /**
     * Property-style mutation to the options.
     *
     * @throws InvalidArgumentException If the property name is unknown.
     * @throws CpfGeneratorOptionsTypeError If the option value has an invalid type.
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *   contains an invalid combination of digits.
     */
    public function __set(string $name, mixed $value): void
    {
        match ($name) {
            'format' => $this->setFormat($value),   // @phpstan-ignore-line argument.type
            'prefix' => $this->setPrefix($value),   // @phpstan-ignore-line argument.type
            default  => throw new InvalidArgumentException("Unknown property: {$name}"),
        };
    }

    /**
     * Returns a shallow copy of all current options. This is useful for creating
     * snapshots of the current configuration.
     *
     * @return array{
     *     format: bool,
     *     prefix: string,
     * }
     */
    public function getAll(): array
    {
        return [...$this->options];
    }

    /**
     * Gets whether the generated CPF string will have the standard formatting
     * (`000.000.000-00`).
     */
    private function getFormat(): bool
    {
        return $this->options['format'];
    }

    /**
     * Sets whether the generated CPF string will have the standard formatting
     * (`000.000.000-00`). The value is converted to a boolean, so truthy/falsy
     * values are handled appropriately.
     *
     * @param mixed $value
     */
    private function setFormat(mixed $value): void
    {
        $actualFormat = $value ?? self::DEFAULT_FORMAT;
        $actualFormat = (bool) $actualFormat;

        $this->options['format'] = $actualFormat;
    }

    /**
     * Gets the string used as the initial string of the generated CPF.
     *
     * Note: If the evaluated prefix (after stripping non-digit characters) is
     * longer than 9 digits, the extra digits are ignored, because a CPF has 9
     * base digits followed by 2 calculated check digits.
     */
    private function getPrefix(): string
    {
        return $this->options['prefix'];
    }

    /**
     * Sets the string used as the initial string of the generated CPF. Only
     * digits are kept and the rest is stripped. If provided, only the
     * missing digits are generated randomly. For example, if the prefix
     * `123456` (6 digits) is given, only the next 3 digits are randomly
     * generated and concatenated to the prefix.
     *
     * Note: If the evaluated prefix (after stripping non-digit characters)
     * is longer than 9 digits, the extra digits are ignored, because a CPF
     * has 9 base digits followed by 2 calculated check digits.
     *
     * @param mixed $value
     *
     * @throws CpfGeneratorOptionsTypeError If the value is not a string.
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *   contains an invalid combination of digits.
     */
    private function setPrefix(mixed $value): void
    {
        $actualPrefix = $value ?? self::DEFAULT_PREFIX;

        $this->assertIsString('prefix', $actualPrefix);

        /** @var string */
        $actualPrefix = preg_replace('/[^0-9]/', '', $actualPrefix);
        $actualPrefix = substr($actualPrefix, 0, self::CPF_PREFIX_MAX_LENGTH);

        $this->validatePrefixBaseId($actualPrefix);
        $this->validatePrefixNonRepeatedDigits($actualPrefix);

        $this->options['prefix'] = $actualPrefix;
    }

    /**
     * Sets multiple options at once. This method allows you to update multiple
     * options in a single call. Only the non-nullable provided options are
     * updated; options not included in the object or set to `null` retain their
     * current values.
     *
     * @param mixed $format
     * @param mixed $prefix
     *
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *   contains an invalid combination of digits.
     * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
     */
    public function set(
        mixed $format = null,
        mixed $prefix = null,
    ): self {
        $previousOptions = $this->options;

        try {
            $this->setFormat($format ?? $this->getFormat());
            $this->setPrefix($prefix ?? $this->getPrefix());
        } catch (Throwable $exception) {
            $this->options = $previousOptions;

            throw $exception;
        }

        return $this;
    }

    /**
     * Throws if the given value is not a string.
     *
     * @param 'prefix' $optionName
     *
     * @phpstan-assert string $value
     *
     * @throws CpfGeneratorOptionsTypeError If the option value is not a string.
     */
    private function assertIsString(string $optionName, mixed $value): void
    {
        if (!is_string($value)) {
            throw new CpfGeneratorOptionsTypeError($optionName, $value, 'string');
        }
    }

    /**
     * Throws if the prefix's digits are all zeros.
     *
     * @throws CpfGeneratorOptionPrefixInvalidException If the prefix's first 9
     *   digits are all zeros.
     */
    private function validatePrefixBaseId(string $partialCpf): void
    {
        if (strlen($partialCpf) < self::CPF_BASE_ID_LENGTH) {
            return;
        }

        $cpfBaseIdString = substr($partialCpf, 0, self::CPF_BASE_ID_LAST_INDEX + 1);

        if ($cpfBaseIdString === self::ZEROED_CPF_BASE_ID) {
            throw new CpfGeneratorOptionPrefixInvalidException(
                $partialCpf,
                'Zeroed base ID is not eligible.',
            );
        }
    }

    /**
     * Throws if the prefix has 9 digits and they are all the same digit.
     *
     * @throws CpfGeneratorOptionPrefixInvalidException If the prefix has 9
     *   digits that are all the same digit.
     */
    private function validatePrefixNonRepeatedDigits(string $partialCpf): void
    {
        if (strlen($partialCpf) < self::CPF_PREFIX_MAX_LENGTH) {
            return;
        }

        $eligibleCpfPrefix = substr($partialCpf, 0, self::CPF_PREFIX_MAX_LENGTH);
        $uniqueCharacters = array_unique(str_split($eligibleCpfPrefix));

        if (count($uniqueCharacters) === 1 && preg_match('/^\d$/', $uniqueCharacters[0] ?? '')) {
            throw new CpfGeneratorOptionPrefixInvalidException(
                $partialCpf,
                'Repeated digits are not considered valid.',
            );
        }
    }
}
