<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

use Lacus\BrUtils\Commons\TypeDescriber;

/**
 * Error raised when a specific option in the formatter configuration has an
 * invalid type. The error message includes the option name, the actual input
 * type and the expected type.
 */
class CpfFormatterOptionsTypeError extends CpfFormatterTypeError
{
    public readonly string $optionName;

    /**
     * @param 'escape'|'hidden'|'hiddenKey'|'hiddenStart'|'hiddenEnd'|'dotKey'|'dashKey'|'encode'|'onFail'|'options' $optionName
     */
    public function __construct(string $optionName, mixed $actualInput, string $expectedType)
    {
        $actualInputType = TypeDescriber::describe($actualInput);

        parent::__construct(
            $actualInput,
            $actualInputType,
            $expectedType,
            "CPF formatting option \"{$optionName}\" must be of type {$expectedType}. Got {$actualInputType}.",
        );
        $this->optionName = $optionName;
    }
}
