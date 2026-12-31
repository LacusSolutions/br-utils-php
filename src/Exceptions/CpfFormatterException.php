<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

use Exception;
use ReflectionClass;

/**
 * Base exception for all `cpf-fmt` rules-related errors.
 *
 * This abstract class extends the native `Exception` and serves as the base for
 * all non-type-related errors in the `CpfFormatter` and its dependencies. It is
 * suitable for validation errors, range errors, and other business logic
 * exceptions that are not strictly type-related.
 */
abstract class CpfFormatterException extends Exception
{
    /**
     * Creates a new CPF formatter exception with the given message.
     *
     * @param string $message Human-readable description of the failure.
     */
    public function __construct(string $message)
    {
        parent::__construct($message);
    }

    /**
     * Get the short class name of the exception instance.
     */
    public function getName(): string
    {
        $thisReflection = new ReflectionClass($this);

        return $thisReflection->getShortName();
    }
}
