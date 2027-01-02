<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Exception;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorTypeError;
use TypeError;

describe('CpfGeneratorTypeError', function () {
    describe('when instantiated through a subclass', function () {
        final class TestTypeError extends CpfGeneratorTypeError
        {
        }

        it('is an instance of `TypeError`', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of `CpfGeneratorTypeError`', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error)->toBeInstanceOf(CpfGeneratorTypeError::class);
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

describe('CpfGeneratorOptionsTypeError', function () {
    describe('when instantiated', function () {
        it('is an instance of `TypeError`', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of `CpfGeneratorTypeError`', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error)->toBeInstanceOf(CpfGeneratorTypeError::class);
        });

        it('sets the `optionName` property', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error->optionName)->toBe('format');
        });

        it('sets the `actualInput` property', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error->actualInput)->toBe(123);
        });

        it('sets the `actualType` property', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error->actualType)->toBe('integer number');
        });

        it('sets the `expectedType` property', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error->expectedType)->toBe('boolean');
        });

        it('has the correct message', function () {
            $optionName = 'format';
            $actualInput = 123;
            $actualInputType = 'integer number';
            $expectedType = 'boolean';
            $message = "CPF generator option \"{$optionName}\" must be of type {$expectedType}. Got {$actualInputType}.";

            $error = new CpfGeneratorOptionsTypeError($optionName, $actualInput, $expectedType);

            expect($error->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $error = new CpfGeneratorOptionsTypeError('format', 123, 'boolean');

            expect($error->getName())->toBe('CpfGeneratorOptionsTypeError');
        });
    });
});

describe('CpfGeneratorException', function () {
    describe('when instantiated through a subclass', function () {
        final class TestException extends CpfGeneratorException
        {
        }

        it('is an instance of `Exception`', function () {
            $exception = new TestException('some error');

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of `CpfGeneratorException`', function () {
            $exception = new TestException('some error');

            expect($exception)->toBeInstanceOf(CpfGeneratorException::class);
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

describe('CpfGeneratorOptionPrefixInvalidException', function () {
    describe('when instantiated', function () {
        it('is an instance of `Exception`', function () {
            $exception = new CpfGeneratorOptionPrefixInvalidException('1.2.3.4.5', 'some reason');

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of `CpfGeneratorException`', function () {
            $exception = new CpfGeneratorOptionPrefixInvalidException('1.2.3.4.5', 'some reason');

            expect($exception)->toBeInstanceOf(CpfGeneratorException::class);
        });

        it('sets the `actualInput` property', function () {
            $exception = new CpfGeneratorOptionPrefixInvalidException('1.2.3.4.5', 'some reason');

            expect($exception->actualInput)->toBe('1.2.3.4.5');
        });

        it('sets the `reason` property', function () {
            $exception = new CpfGeneratorOptionPrefixInvalidException('1.2.3.4.5', 'some reason');

            expect($exception->reason)->toBe('some reason');
        });

        it('has the correct message', function () {
            $actualInput = '1.2.3.4.5';
            $reason = 'some reason';
            $message = "CPF generator option \"prefix\" with value \"{$actualInput}\" is invalid. {$reason}";

            $exception = new CpfGeneratorOptionPrefixInvalidException($actualInput, $reason);

            expect($exception->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $exception = new CpfGeneratorOptionPrefixInvalidException('1.2.3.4.5', 'some reason');

            expect($exception->getName())->toBe('CpfGeneratorOptionPrefixInvalidException');
        });
    });
});
