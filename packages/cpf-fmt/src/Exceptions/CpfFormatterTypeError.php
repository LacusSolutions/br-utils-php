<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

use ReflectionClass;
use TypeError;

/**
 * Base error for all `cpf-fmt` type-related errors.
 *
 * This abstract class extends the native `TypeError` and serves as the base for
 * all type validation errors in the CPF formatter.
 */
abstract class CpfFormatterTypeError extends TypeError
{
    public readonly mixed $actualInput;
    public readonly string $actualType;
    public readonly string $expectedType;

    /**
     * Creates a new CPF formatter type error.
     *
     * @param mixed $actualInput The original value that failed validation; preserved as-is.
     * @param string $actualType Human-readable description of the actual value type.
     * @param string $expectedType Human-readable description of the expected type.
     * @param string $message Full error message.
     */
    public function __construct(
        mixed $actualInput,
        string $actualType,
        string $expectedType,
        string $message,
    ) {
        parent::__construct($message);
        $this->actualInput = $actualInput;
        $this->actualType = $actualType;
        $this->expectedType = $expectedType;
    }

    /**
     * Get the short class name of the error instance.
     */
    public function getName(): string
    {
        $thisReflection = new ReflectionClass($this);

        return $thisReflection->getShortName();
    }
}
