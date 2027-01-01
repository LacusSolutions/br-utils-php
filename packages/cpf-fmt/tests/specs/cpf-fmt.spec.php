<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use function Lacus\BrUtils\Cpf\cpf_fmt;

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;

describe('cpf_fmt', function () {
    describe('when called', function () {
        it('matches CpfFormatter->format behavior', function () {
            $input = '12345678910';
            $formatter = new CpfFormatter();

            expect(cpf_fmt($input))->toBe($formatter->format($input));
        });

        it('accepts named options and forwards formatting behavior', function () {
            expect(cpf_fmt('12345678910', dotKey: ' ', dashKey: '_'))->toBe('123 456 789_10');
        });

        it('accepts an options instance', function () {
            $options = new CpfFormatterOptions(hidden: true, hiddenKey: '#');

            expect(cpf_fmt('12345678910', $options))->toBe('123.###.###-##');
        });

        it('accepts an array of strings', function () {
            expect(cpf_fmt(['123', '.', '456', '.', '789', '-', '10']))->toBe('123.456.789-10');
        });

        it('masks hidden digits', function () {
            expect(cpf_fmt('12345678910', hidden: true))->toBe('123.***.***-**');
        });

        it('URL-encodes the result', function () {
            expect(cpf_fmt('12345678910', dashKey: '/', encode: true))->toBe('123.456.789%2F10');
        });

        it('uses the configured onFail callback', function () {
            expect(cpf_fmt('abc', onFail: fn ($value) => strtoupper($value)))->toBe('ABC');
        });

        it('returns an empty string for invalid length by default', function () {
            expect(cpf_fmt('abc'))->toBe('');
        });

        it('throws CpfFormatterInputTypeError for invalid input type', function () {
            expect(fn () => cpf_fmt(123))->toThrow(CpfFormatterInputTypeError::class);
        });
    });
});
