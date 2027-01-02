<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

/**
 * Exception raised when the CPF option `prefix` is invalid. This is a business
 * logic exception and it is highly recommended that users of the library catch
 * it and handle it appropriately.
 */
class CpfGeneratorOptionPrefixInvalidException extends CpfGeneratorException
{
    public readonly string $actualInput;
    public readonly string $reason;

    /**
     * Creates a new CPF generator prefix validation exception.
     *
     * @param string $actualInput The sanitized prefix value that failed validation.
     * @param string $reason Human-readable explanation of why the prefix is invalid.
     */
    public function __construct(string $actualInput, string $reason)
    {
        parent::__construct("CPF generator option \"prefix\" with value \"{$actualInput}\" is invalid. {$reason}");
        $this->actualInput = $actualInput;
        $this->reason = $reason;
    }
}
