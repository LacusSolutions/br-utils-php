<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Cpf\Exceptions;

use Lacus\BrUtils\Commons\TypeDescriber;
use ReflectionClass;
use TypeError;

/**
 * Base error for all `cpf-gen` type-related errors.
 *
 * This abstract class extends the native `TypeError` and serves as the base for
 * all type validation errors in the CPF generator.
 */
abstract class CpfGeneratorTypeError extends TypeError
{
    /**
     * Maximum array nesting depth used while describing the offending value type.
     */
    private const MAX_DESCRIBE_DEPTH = 8;

    /**
     * Maximum number of arrays visited while describing the offending value type.
     */
    private const MAX_DESCRIBE_NODES = 1024;

    /**
     * Maximum number of array elements scanned while describing the offending
     * value type.
     */
    private const MAX_SCAN_ELEMENTS = 2048;

    public readonly mixed $actualInput;
    public readonly string $actualType;
    public readonly string $expectedType;

    /**
     * Creates a new CPF generator type error.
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

    /**
     * Describes the type of an invalid value with bounded array traversal so
     * recursive arrays cannot exhaust memory or stack. Scalar values always
     * delegate to `TypeDescriber`, even after the array budget is exhausted.
     *
     * @param mixed $value
     */
    protected static function describeValueType(mixed $value): string
    {
        $budget = self::MAX_DESCRIBE_NODES;
        $elementBudget = self::MAX_SCAN_ELEMENTS;

        return self::describeInput($value, false, 0, $budget, $elementBudget);
    }

    /**
     * Describes the input type with bounded array traversal.
     *
     * @param mixed $value
     * @param bool $inArray
     * @param int $depth
     * @param int $budget Shared array traversal budget (decremented for each visited array)
     * @param int $elementBudget Shared element scan budget (decremented for each scanned array element)
     */
    private static function describeInput(
        mixed $value,
        bool $inArray,
        int $depth,
        int &$budget,
        int &$elementBudget,
    ): string {
        if (!is_array($value)) {
            return TypeDescriber::describe($value, $inArray);
        }

        if ($budget <= 0) {
            return 'Array';
        }

        $budget--;

        if ($value === []) {
            return 'Array (empty)';
        }

        if ($depth >= self::MAX_DESCRIBE_DEPTH) {
            return 'Array';
        }

        $types = [];

        foreach ($value as $item) {
            if ($elementBudget <= 0) {
                $types[] = '...';
                break;
            }

            $elementBudget--;
            $types[] = self::describeInput($item, true, $depth + 1, $budget, $elementBudget);
        }

        $types = array_values(array_unique($types));
        sort($types);

        if (count($types) === 1) {
            return $types[0] . '[]';
        }

        return '(' . implode(' | ', $types) . ')[]';
    }
}
