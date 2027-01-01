<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Exception;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputLengthException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterTypeError;
use TypeError;

describe('CpfFormatterTypeError', function () {
    describe('when instantiated through a subclass', function () {
        final class TestTypeError extends CpfFormatterTypeError
        {
        }

        it('is an instance of TypeError', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of CpfFormatterTypeError', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error)->toBeInstanceOf(CpfFormatterTypeError::class);
        });

        it('sets the `actualInput` property', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error->actualInput)->toBe(123);
        });

        it('sets the `actualType` property', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error->actualType)->toBe('number');
        });

        it('sets the `expectedType` property', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error->expectedType)->toBe('string');
        });

        it('has the correct message', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error->getMessage())->toBe('some error');
        });

        it('has the correct name', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error->getName())->toBe('TestTypeError');
        });
    });
});

describe('CpfFormatterInputTypeError', function () {
    describe('when instantiated', function () {
        it('is an instance of TypeError', function () {
            $error = new CpfFormatterInputTypeError(123, 'string');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of CpfFormatterTypeError', function () {
            $error = new CpfFormatterInputTypeError(123, 'string');

            expect($error)->toBeInstanceOf(CpfFormatterTypeError::class);
        });

        it('sets the `actualInput` property', function () {
            $error = new CpfFormatterInputTypeError(123, 'string');

            expect($error->actualInput)->toBe(123);
        });

        it('sets the `actualType` property', function () {
            $error = new CpfFormatterInputTypeError(123, 'string');

            expect($error->actualType)->toBe('integer number');
        });

        it('sets the `expectedType` property', function () {
            $error = new CpfFormatterInputTypeError(123, 'string or string[]');

            expect($error->expectedType)->toBe('string or string[]');
        });

        it('has the correct message', function () {
            $actualInput = 123;
            $actualType = 'integer number';
            $expectedType = 'string or string[]';
            $message = "CPF input must be of type {$expectedType}. Got {$actualType}.";

            $error = new CpfFormatterInputTypeError($actualInput, $expectedType);

            expect($error->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $error = new CpfFormatterInputTypeError(123, 'string or string[]');

            expect($error->getName())->toBe('CpfFormatterInputTypeError');
        });

        it('preserves scalar classification in large flat arrays', function () {
            $error = new CpfFormatterInputTypeError(array_fill(0, 1024, 1), 'string or string[]');

            expect($error->actualType)->toBe('number[]');
        });

        it('preserves scalar classification after the array budget is exhausted', function () {
            $input = array_fill(0, 1023, []);
            $input[] = 1;
            $error = new CpfFormatterInputTypeError($input, 'string or string[]');

            expect($error->actualType)->toBe('(Array (empty) | number)[]');
        });

        it('marks truncated wide nested arrays explicitly', function () {
            $input = array_fill(0, 1023, array_fill(0, 40, 1));
            $error = new CpfFormatterInputTypeError($input, 'string or string[]');

            expect($error->actualType)->toContain('...');
        });
    });
});

describe('CpfFormatterOptionsTypeError', function () {
    describe('when instantiated', function () {
        it('is an instance of TypeError', function () {
            $error = new CpfFormatterOptionsTypeError('hidden', 123, 'boolean');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of CpfFormatterTypeError', function () {
            $error = new CpfFormatterOptionsTypeError('hidden', 123, 'boolean');

            expect($error)->toBeInstanceOf(CpfFormatterTypeError::class);
        });

        it('sets the `optionName` property', function () {
            $error = new CpfFormatterOptionsTypeError('hiddenKey', 123, 'boolean');

            expect($error->optionName)->toBe('hiddenKey');
        });

        it('sets the `actualInput` property', function () {
            $error = new CpfFormatterOptionsTypeError('hiddenKey', 123, 'boolean');

            expect($error->actualInput)->toBe(123);
        });

        it('sets the `actualType` property', function () {
            $error = new CpfFormatterOptionsTypeError('hiddenKey', 123, 'boolean');

            expect($error->actualType)->toBe('integer number');
        });

        it('sets the `expectedType` property', function () {
            $error = new CpfFormatterOptionsTypeError('hiddenKey', 123, 'boolean');

            expect($error->expectedType)->toBe('boolean');
        });

        it('has the correct message', function () {
            $optionName = 'hiddenKey';
            $actualInput = 123;
            $actualInputType = 'integer number';
            $expectedType = 'boolean';
            $message = "CPF formatting option \"{$optionName}\" must be of type {$expectedType}. Got {$actualInputType}.";

            $error = new CpfFormatterOptionsTypeError($optionName, $actualInput, $expectedType);

            expect($error->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $error = new CpfFormatterOptionsTypeError('hiddenKey', 123, 'boolean');

            expect($error->getName())->toBe('CpfFormatterOptionsTypeError');
        });
    });
});

describe('CpfFormatterException', function () {
    describe('when instantiated through a subclass', function () {
        final class TestException extends CpfFormatterException
        {
        }

        it('is an instance of Exception', function () {
            $exception = new TestException('some error');

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of CpfFormatterException', function () {
            $exception = new TestException('some error');

            expect($exception)->toBeInstanceOf(CpfFormatterException::class);
        });

        it('has the correct message', function () {
            $exception = new TestException('some exception');

            expect($exception->getMessage())->toBe('some exception');
        });

        it('has the correct name', function () {
            $exception = new TestException('some error');

            expect($exception->getName())->toBe('TestException');
        });
    });
});

describe('CpfFormatterInputLengthException', function () {
    describe('when instantiated', function () {
        it('is an instance of Exception', function () {
            $exception = new CpfFormatterInputLengthException('1.2.3.4.5', '12345', 11);

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of CpfFormatterException', function () {
            $exception = new CpfFormatterInputLengthException('1.2.3.4.5', '12345', 11);

            expect($exception)->toBeInstanceOf(CpfFormatterException::class);
        });

        it('sets the `actualInput` property', function () {
            $exception = new CpfFormatterInputLengthException('1.2.3.4.5', '12345', 11);

            expect($exception->actualInput)->toBe('1.2.3.4.5');
        });

        it('sets the `evaluatedInput` property', function () {
            $exception = new CpfFormatterInputLengthException('1.2.3.4.5', '12345', 11);

            expect($exception->evaluatedInput)->toBe('12345');
        });

        it('sets the `expectedLength` property', function () {
            $exception = new CpfFormatterInputLengthException('1.2.3.4.5', '12345', 11);

            expect($exception->expectedLength)->toBe(11);
        });

        it('has the correct message', function () {
            $actualInput = '1.2.3.4.5';
            $evaluatedInput = '12345';
            $expectedLength = 11;
            $message = "CPF input \"{$actualInput}\" does not contain {$expectedLength} digits. Got " . strlen($evaluatedInput) . " in \"{$evaluatedInput}\".";

            $exception = new CpfFormatterInputLengthException($actualInput, $evaluatedInput, $expectedLength);

            expect($exception->getMessage())->toBe($message);
        });

        it('formats array input in the message', function () {
            $actualInput = ['123', '.', '45'];
            $evaluatedInput = '12345';
            $expectedLength = 11;
            $message = "CPF input [\"123\",\".\",\"45\"] does not contain {$expectedLength} digits. Got 5 in \"{$evaluatedInput}\".";

            $exception = new CpfFormatterInputLengthException($actualInput, $evaluatedInput, $expectedLength);

            expect($exception->getMessage())->toBe($message);
            expect($exception->actualInput)->toBe($actualInput);
        });

        it('handles array input containing malformed UTF-8', function () {
            $actualInput = ["12345\xFF"];

            $exception = new CpfFormatterInputLengthException($actualInput, '12345', 11);

            expect($exception->actualInput)->toBe($actualInput);
            expect($exception->getMessage())->toContain('does not contain 11 digits');
        });

        it('omits evaluated input when it matches the original input', function () {
            $exception = new CpfFormatterInputLengthException('12345', '12345', 11);

            expect($exception->getMessage())->toBe('CPF input "12345" does not contain 11 digits. Got 5.');
        });

        it('has the correct name', function () {
            $exception = new CpfFormatterInputLengthException('1.2.3.4.5', '12345', 11);

            expect($exception->getName())->toBe('CpfFormatterInputLengthException');
        });
    });
});

describe('CpfFormatterOptionsHiddenRangeInvalidException', function () {
    describe('when instantiated', function () {
        it('is an instance of Exception', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of CpfFormatterException', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception)->toBeInstanceOf(CpfFormatterException::class);
        });

        it('sets the `optionName` property', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception->optionName)->toBe('hiddenStart');
        });

        it('sets the `actualInput` property', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception->actualInput)->toBe(123);
        });

        it('sets the `minExpectedValue` property', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception->minExpectedValue)->toBe(0);
        });

        it('sets the `maxExpectedValue` property', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception->maxExpectedValue)->toBe(10);
        });

        it('has the correct message', function () {
            $optionName = 'hiddenStart';
            $actualInput = 123;
            $minExpectedValue = 0;
            $maxExpectedValue = 10;
            $message = "CPF formatting option \"{$optionName}\" must be an integer between {$minExpectedValue} and {$maxExpectedValue}. Got {$actualInput}.";

            $exception = new CpfFormatterOptionsHiddenRangeInvalidException($optionName, $actualInput, $minExpectedValue, $maxExpectedValue);

            expect($exception->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $exception = new CpfFormatterOptionsHiddenRangeInvalidException('hiddenStart', 123, 0, 10);

            expect($exception->getName())->toBe('CpfFormatterOptionsHiddenRangeInvalidException');
        });
    });
});

describe('CpfFormatterOptionsForbiddenKeyCharacterException', function () {
    describe('when instantiated', function () {
        it('is an instance of Exception', function () {
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException('hiddenKey', 'x', ['x']);

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of CpfFormatterException', function () {
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException('hiddenKey', 'x', ['x']);

            expect($exception)->toBeInstanceOf(CpfFormatterException::class);
        });

        it('sets the `optionName` property', function () {
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException('hiddenKey', 'x', ['x']);

            expect($exception->optionName)->toBe('hiddenKey');
        });

        it('sets the `actualInput` property', function () {
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException('hiddenKey', 'x', ['x']);

            expect($exception->actualInput)->toBe('x');
        });

        it('sets the `forbiddenCharacters` property', function () {
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException('hiddenKey', 'x', ['x']);

            expect($exception->forbiddenCharacters)->toBe(['x']);
        });

        it('has the correct message', function () {
            $optionName = 'hiddenKey';
            $actualInput = 'x';
            $forbiddenCharacters = implode('", "', ['x', 'Y']);
            $message = "Value \"{$actualInput}\" for CPF formatting option \"{$optionName}\" contains disallowed characters (\"{$forbiddenCharacters}\").";
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException($optionName, $actualInput, ['x', 'Y']);

            expect($exception->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $exception = new CpfFormatterOptionsForbiddenKeyCharacterException('hiddenKey', 'x', ['x']);

            expect($exception->getName())->toBe('CpfFormatterOptionsForbiddenKeyCharacterException');
        });
    });
});
