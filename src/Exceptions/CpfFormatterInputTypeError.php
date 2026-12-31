<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

use Lacus\BrUtils\Commons\TypeDescriber;

/**
 * Error raised when the input provided to the CPF formatter is not of the
 * expected type. The error message includes both the actual input type and the
 * expected type.
 */
class CpfFormatterInputTypeError extends CpfFormatterTypeError
{
    /**
     * Maximum array nesting depth used while describing the input type.
     */
    private const MAX_DESCRIBE_DEPTH = 8;

    /**
     * Creates a new CPF formatter input type error.
     *
     * @param mixed $actualInput The original input; preserved as-is even when it contains recursive arrays.
     * @param string $expectedType Human-readable description of the expected input type.
     */
    public function __construct(mixed $actualInput, string $expectedType)
    {
        $actualInputType = self::describeInput($actualInput);

        parent::__construct(
            $actualInput,
            $actualInputType,
            $expectedType,
            "CPF input must be of type {$expectedType}. Got {$actualInputType}.",
        );
    }

    /**
     * Describes the input type with bounded array traversal so recursive arrays
     * cannot exhaust memory. Non-array values delegate to `TypeDescriber`.
     *
     * @param mixed $value
     * @param bool $inArray
     * @param int $depth
     *
     * @return string
     */
    private static function describeInput(mixed $value, bool $inArray = false, int $depth = 0): string
    {
        if (!is_array($value)) {
            return TypeDescriber::describe($value, $inArray);
        }

        if ($value === []) {
            return 'Array (empty)';
        }

        if ($depth >= self::MAX_DESCRIBE_DEPTH) {
            return 'Array';
        }

        $types = array_unique(array_map(
            static fn (mixed $item): string => self::describeInput($item, true, $depth + 1),
            $value,
        ));
        $types = array_values($types);
        sort($types);

        if (count($types) === 1) {
            return $types[0] . '[]';
        }

        return '(' . implode(' | ', $types) . ')[]';
    }
}
