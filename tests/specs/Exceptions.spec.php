<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Exception;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorException;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorTypeError;
use TypeError;

describe('CpfValidatorTypeError', function () {
    describe('when instantiated through a subclass', function () {
        final class TestTypeError extends CpfValidatorTypeError
        {
        }

        it('is an instance of `TypeError`', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of `CpfValidatorTypeError`', function () {
            $error = new TestTypeError(123, 'number', 'string', 'some error');

            expect($error)->toBeInstanceOf(CpfValidatorTypeError::class);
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

describe('CpfValidatorInputTypeError', function () {
    describe('when instantiated', function () {
        it('is an instance of `TypeError`', function () {
            $error = new CpfValidatorInputTypeError(123, 'string');

            expect($error)->toBeInstanceOf(TypeError::class);
        });

        it('is an instance of `CpfValidatorTypeError`', function () {
            $error = new CpfValidatorInputTypeError(123, 'string');

            expect($error)->toBeInstanceOf(CpfValidatorTypeError::class);
        });

        it('sets the `actualInput` property', function () {
            $error = new CpfValidatorInputTypeError(123, 'string');

            expect($error->actualInput)->toBe(123);
        });

        it('sets the `actualType` property', function () {
            $error = new CpfValidatorInputTypeError(123, 'string');

            expect($error->actualType)->toBe('integer number');
        });

        it('sets the `expectedType` property', function () {
            $error = new CpfValidatorInputTypeError(123, 'string or string[]');

            expect($error->expectedType)->toBe('string or string[]');
        });

        it('has the correct message', function () {
            $actualInput = 123;
            $actualType = 'integer number';
            $expectedType = 'string or string[]';
            $message = "CPF input must be of type {$expectedType}. Got {$actualType}.";

            $error = new CpfValidatorInputTypeError($actualInput, $expectedType);

            expect($error->getMessage())->toBe($message);
        });

        it('has the correct name', function () {
            $error = new CpfValidatorInputTypeError(123, 'string or string[]');

            expect($error->getName())->toBe('CpfValidatorInputTypeError');
        });
    });
});

describe('CpfValidatorException', function () {
    describe('when instantiated through a subclass', function () {
        final class TestException extends CpfValidatorException
        {
        }

        it('is an instance of `Exception`', function () {
            $exception = new TestException('some error');

            expect($exception)->toBeInstanceOf(Exception::class);
        });

        it('is an instance of `CpfValidatorException`', function () {
            $exception = new TestException('some error');

            expect($exception)->toBeInstanceOf(CpfValidatorException::class);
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
