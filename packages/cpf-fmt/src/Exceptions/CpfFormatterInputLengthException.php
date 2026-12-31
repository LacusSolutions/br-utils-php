<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

/**
 * Exception raised when the CPF string input (after optional processing) does
 * not have the required length. A valid CPF must contain exactly 11 digits. The
 * error message distinguishes between the original input and the evaluated one
 * (which strips punctuation characters).
 */
class CpfFormatterInputLengthException extends CpfFormatterException
{
    /** @var string|list<string> */
    public readonly string|array $actualInput;
    public readonly string $evaluatedInput;
    public readonly int $expectedLength;

    /**
     * @param string|list<string> $actualInput
     */
    public function __construct(string|array $actualInput, string $evaluatedInput, int $expectedLength)
    {
        $fmtActualInput = is_string($actualInput)
            ? "\"{$actualInput}\""
            : (json_encode(
                $actualInput,
                JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR,
            ) ?: 'Array');
        $fmtEvaluatedInput = $actualInput === $evaluatedInput
            ? (string) strlen($evaluatedInput)
            : strlen($evaluatedInput) . ' in "' . $evaluatedInput . '"';

        parent::__construct("CPF input {$fmtActualInput} does not contain {$expectedLength} digits. Got {$fmtEvaluatedInput}.");
        $this->actualInput = $actualInput;
        $this->evaluatedInput = $evaluatedInput;
        $this->expectedLength = $expectedLength;
    }
}
