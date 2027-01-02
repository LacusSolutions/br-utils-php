<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf;

use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;
use Throwable;

/**
 * Validator for CPF (Cadastro de Pessoa Física) identifiers.
 * Validates CPF strings according to the Brazilian CPF validation algorithm.
 */
class CpfValidator
{
    /**
     * The standard length of a CPF (Cadastro de Pessoa Física) identifier (11
     * digits).
     */
    public const CPF_LENGTH = 11;

    /**
     * Validates a CPF input.
     *
     * Strips non-digit characters, requires exactly 11 digits, and delegates
     * check-digit and repeated-digit validation to `CpfCheckDigits` from
     * `lacus/cpf-dv`. Invalid CPF data returns `false` without throwing.
     *
     * @param string|list<string> $cpfInput
     *
     * @throws CpfValidatorInputTypeError If the input is not a string or an
     *     array of strings.
     */
    public function isValid($cpfInput): bool
    {
        $actualInput = $this->toStringInput($cpfInput);
        $sanitizedCpf = preg_replace('/[^0-9]/', '', $actualInput) ?? '';

        if (strlen($sanitizedCpf) !== self::CPF_LENGTH) {
            return false;
        }

        try {
            $cpfCheckDigits = new CpfCheckDigits($sanitizedCpf);

            return $sanitizedCpf === $cpfCheckDigits->cpf;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Normalizes the input to a string.
     *
     * @throws CpfValidatorInputTypeError If the input is not a string or an
     *     array of strings.
     */
    private function toStringInput(mixed $cpfInput): string
    {
        if (is_string($cpfInput)) {
            return $cpfInput;
        }

        if (is_array($cpfInput)) {
            $parts = [];

            foreach ($cpfInput as $item) {
                if (!is_string($item)) {
                    throw new CpfValidatorInputTypeError($cpfInput, 'string or string[]');
                }

                $parts[] = $item;
            }

            return implode('', $parts);
        }

        throw new CpfValidatorInputTypeError($cpfInput, 'string or string[]');
    }
}
