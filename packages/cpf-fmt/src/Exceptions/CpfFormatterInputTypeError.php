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
     * Maximum number of values visited while describing the input type.
     */
    private const MAX_DESCRIBE_NODES = 1024;

    /**
     * Creates a new CPF formatter input type error.
     *
     * @param mixed $actualInput The original input; preserved as-is even when it contains recursive arrays.
     * @param string $expectedType Human-readable description of the expected input type.
     */
    public function __construct(mixed $actualInput, string $expectedType)
    {
        $budget = self::MAX_DESCRIBE_NODES;
        $actualInputType = self::describeInput($actualInput, false, 0, $budget);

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
     * @param int $budget Shared traversal budget (decremented for each visited value)
     *
     * @return string
     */
    private static function describeInput(mixed $value, bool $inArray, int $depth, int &$budget): string
    {
        if ($budget <= 0) {
            return 'Array';
        }

        $budget--;

        if (!is_array($value)) {
            return TypeDescriber::describe($value, $inArray);
        }

        if ($value === []) {
            return 'Array (empty)';
        }

        if ($depth >= self::MAX_DESCRIBE_DEPTH) {
            return 'Array';
        }

        $types = [];

        foreach ($value as $item) {
            $types[] = self::describeInput($item, true, $depth + 1, $budget);
        }

        $types = array_values(array_unique($types));
        sort($types);

        if (count($types) === 1) {
            return $types[0] . '[]';
        }

        return '(' . implode(' | ', $types) . ')[]';
    }
}
