<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Lacus\BrUtils\Commons\SequenceGenerator;
use Lacus\BrUtils\Commons\SequenceType;
use Lacus\BrUtils\Cpf\Exceptions\CpfCheckDigitsException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;

/**
 * Generator for CPF (Cadastro de Pessoa Física) identifiers. Builds valid
 * 11-digit CPF values by combining an optional prefix with a randomly generated
 * sequence and computed check digits. Options control prefix and whether the
 * result is formatted (`000.000.000-00`).
 */
class CpfGenerator
{
    private const CPF_DOT_KEY = '.';
    private const CPF_DASH_KEY = '-';

    /**
     * The default options used by this generator instance.
     */
    private readonly CpfGeneratorOptions $options;

    /**
     * Creates a new `CpfGenerator` with optional default options.
     *
     * Default options apply to every call to `generate` unless overridden by the
     * per-call `options` argument. Options control prefix and whether the
     * generated CPF is formatted.
     *
     * When `$options` is a `CpfGeneratorOptions` instance, that instance is used
     * directly (no copy is created). Mutating it later (e.g. via the `options`
     * getter or the original reference) affects future `generate` calls that do
     * not pass per-call options. When nothing is passed, a new
     * `CpfGeneratorOptions` instance is created from the named arguments.
     *
     * @param ?CpfGeneratorOptions $options
     * @param mixed $format
     * @param mixed $prefix
     *
     * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *   contains an invalid combination of digits.
     */
    public function __construct(
        ?CpfGeneratorOptions $options = null,
        mixed $format = null,
        mixed $prefix = null,
    ) {
        $this->options = $options instanceof CpfGeneratorOptions
            ? $options
            : new CpfGeneratorOptions(
                format: $format,
                prefix: $prefix,
                overrides: [$options],
            );
    }

    /**
     * Returns the default options used by this generator when per-call options
     * are not provided.
     *
     * The returned object is the same instance used internally; mutating it (e.g.
     * via setters on `CpfGeneratorOptions`) affects future `generate` calls that
     * do not pass `options`.
     */
    public function getOptions(): CpfGeneratorOptions
    {
        return $this->options;
    }

    /**
     * Generates a valid CPF value.
     *
     * Builds a 9-digit CPF base from the configured prefix (if any), a random
     * sequence of digits, and two computed check digits. If formatting is
     * enabled, the result is returned as `000.000.000-00`.
     *
     * Per-call `options` are merged over the instance default options for this
     * call only; the instance defaults are unchanged.
     *
     * @param ?CpfGeneratorOptions $options
     * @param mixed $format
     * @param mixed $prefix
     *
     * @throws CpfGeneratorOptionsTypeError If any option has an invalid type.
     * @throws CpfGeneratorOptionPrefixInvalidException If the `prefix` option
     *   contains an invalid combination of digits.
     */
    public function generate(
        ?CpfGeneratorOptions $options = null,
        mixed $format = null,
        mixed $prefix = null,
    ): string {
        $actualOptions = new CpfGeneratorOptions(
            ...$this->options->getAll(),
            overrides: [
                [
                    'format' => $format,
                    'prefix' => $prefix,
                ],
                $options ?? [],
            ],
        );

        $digitsToGenerate = CpfGeneratorOptions::CPF_PREFIX_MAX_LENGTH - strlen($actualOptions->prefix);
        $generatedDigits = SequenceGenerator::generate($digitsToGenerate, SequenceType::Numeric);
        $generatedCpf = $actualOptions->prefix . $generatedDigits;

        try {
            $cpfCheckDigits = new CpfCheckDigits($generatedCpf);
            $generatedCpf = $cpfCheckDigits->cpf;
        } catch (CpfCheckDigitsException $e) {
            return $this->generate($options, $format, $prefix);
        }

        if ($actualOptions->format) {
            $generatedCpf =
                substr($generatedCpf, 0, 3) .
                self::CPF_DOT_KEY .
                substr($generatedCpf, 3, 3) .
                self::CPF_DOT_KEY .
                substr($generatedCpf, 6, 3) .
                self::CPF_DASH_KEY .
                substr($generatedCpf, 9, 2);
        }

        return $generatedCpf;
    }
}
