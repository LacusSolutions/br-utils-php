<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

/**
 * Error raised when the input provided to the CPF formatter is not of the
 * expected type. The error message includes both the actual input type and the
 * expected type.
 */
class CpfFormatterInputTypeError extends CpfFormatterTypeError
{
    /**
     * Creates a new CPF formatter input type error.
     *
     * @param mixed $actualInput The original input; preserved as-is even when it contains recursive arrays.
     * @param string $expectedType Human-readable description of the expected input type.
     */
    public function __construct(mixed $actualInput, string $expectedType)
    {
        $actualInputType = static::describeValueType($actualInput);

        parent::__construct(
            $actualInput,
            $actualInputType,
            $expectedType,
            "CPF input must be of type {$expectedType}. Got {$actualInputType}.",
        );
    }
}
