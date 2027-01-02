<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

/**
 * Error raised when a specific option in the generator configuration has an
 * invalid type. The error message includes the option name, the actual input
 * type and the expected type.
 */
class CpfGeneratorOptionsTypeError extends CpfGeneratorTypeError
{
    public readonly string $optionName;

    /**
     * Creates a new CPF generator options type error.
     *
     * @param 'format'|'prefix' $optionName
     * @param mixed $actualInput The original option value; preserved as-is even for recursive arrays.
     * @param string $expectedType Human-readable description of the expected type.
     */
    public function __construct(string $optionName, mixed $actualInput, string $expectedType)
    {
        $actualInputType = static::describeValueType($actualInput);

        parent::__construct(
            $actualInput,
            $actualInputType,
            $expectedType,
            "CPF generator option \"{$optionName}\" must be of type {$expectedType}. Got {$actualInputType}.",
        );
        $this->optionName = $optionName;
    }
}
