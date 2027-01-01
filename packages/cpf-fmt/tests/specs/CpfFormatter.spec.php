<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Closure;
use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputLengthException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;
use stdClass;

describe('CpfFormatter', function () {
    describe('constructor', function () {
        describe('when called with no arguments', function () {
            it('creates an instance with default options', function () {
                $defaultOptions = new CpfFormatterOptions();

                $formatter = new CpfFormatter();

                expect($formatter->getOptions()->getAll())->toBe($defaultOptions->getAll());
            });
        });

        describe('when called with arguments', function () {
            it('uses the provided options instance', function () {
                $options = new CpfFormatterOptions();

                $formatter = new CpfFormatter($options);

                expect($formatter->getOptions())->toBe($options);
            });

            it('shares the provided options instance by reference', function () {
                $options = new CpfFormatterOptions();
                $formatter = new CpfFormatter($options);

                $options->hidden = true;

                expect($formatter->format('12345678910'))->toBe('123.***.***-**');
            });

            it('overrides the default options with the provided ones (named arguments)', function () {
                $options = [
                    'hidden' => true,
                    'dotKey' => '_',
                    'dashKey' => '~',
                    'encode' => true,
                ];

                $formatter = new CpfFormatter(...$options);

                expect($formatter->getOptions()->getAll())->toMatchArray($options);
            });

            it('overrides the default options with the provided ones (`CpfFormatterOptions` instance)', function () {
                $options = new CpfFormatterOptions(
                    hidden: true,
                    dotKey: '_',
                    dashKey: '~',
                    encode: true,
                );

                $formatter = new CpfFormatter($options);

                expect($formatter->getOptions()->getAll())->toBe($options->getAll());
            });
        });
    });

    describe('`format` method', function () {
        $format = null;

        beforeEach(function () use (&$format) {
            $formatter = new CpfFormatter();

            $format = Closure::fromCallable([$formatter, 'format']);
        });

        describe('when input is a string', function () use (&$format) {
            it('handles the input with no formatting', function () use (&$format) {
                $result = $format('12345678910');

                expect($result)->toBe('123.456.789-10');
            });

            it('handles the input with standard formatting', function () use (&$format) {
                $result = $format('123.456.789-10');

                expect($result)->toBe('123.456.789-10');
            });

            it('handles the input with custom formatting', function () use (&$format) {
                $result = $format('123 456 789 _ 10');

                expect($result)->toBe('123.456.789-10');
            });

            it('handles legacy formatted input', function () use (&$format) {
                $result = $format('809.765.110-61');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with dashes', function () use (&$format) {
                $result = $format('809-765-110-61');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with spaces', function () use (&$format) {
                $result = $format('809 765 110 61');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with trailing space', function () use (&$format) {
                $result = $format('80976511061 ');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with leading space', function () use (&$format) {
                $result = $format(' 80976511061');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with individual dots', function () use (&$format) {
                $result = $format('8.0.9.7.6.5.1.1.0.6.1');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with individual dashes', function () use (&$format) {
                $result = $format('8-0-9-7-6-5-1-1-0-6-1');

                expect($result)->toBe('809.765.110-61');
            });

            it('handles input with individual spaces', function () use (&$format) {
                $result = $format('8 0 9 7 6 5 1 1 0 6 1');

                expect($result)->toBe('809.765.110-61');
            });

            it('strips non-digit characters', function () use (&$format) {
                $result = $format('80976511061abc');

                expect($result)->toBe('809.765.110-61');
            });

            it('strips mixed non-digit separators', function () use (&$format) {
                $result = $format('809765110 dv 61');

                expect($result)->toBe('809.765.110-61');
            });

            it('preserves leading zeros', function () use (&$format) {
                $result = $format('03603568195');

                expect($result)->toBe('036.035.681-95');
            });
        });

        describe('when input is an array', function () use (&$format) {
            it('handles array of only digits', function () use (&$format) {
                $result = $format(['1', '2', '3', '4', '5', '6', '7', '8', '9', '1', '0']);

                expect($result)->toBe('123.456.789-10');
            });

            it('handles array of single item', function () use (&$format) {
                $result = $format(['12345678910']);

                expect($result)->toBe('123.456.789-10');
            });

            it('handles array of grouped digits', function () use (&$format) {
                $result = $format(['123', '456', '789', '10']);

                expect($result)->toBe('123.456.789-10');
            });

            it('handles array of grouped digits and punctuation', function () use (&$format) {
                $result = $format(['123', '.', '456', '.', '789', '-', '10']);

                expect($result)->toBe('123.456.789-10');
            });
        });

        describe('when input is not string or array of strings', function () use (&$format) {
            it('throws CpfFormatterInputTypeError on input of null', function () use (&$format) {
                try {
                    $format(null);
                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error)->toBeInstanceOf(CpfFormatterInputTypeError::class);
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBeNull();
                    expect($error->actualType)->toBe('null');
                }
            });

            it('throws CpfFormatterInputTypeError on integer number', function () use (&$format) {
                try {
                    $format(42);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBe(42);
                    expect($error->actualType)->toBe('integer number');
                }
            });

            it('throws CpfFormatterInputTypeError on float number', function () use (&$format) {
                try {
                    $format(3.14);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBe(3.14);
                    expect($error->actualType)->toBe('float number');
                }
            });

            it('throws CpfFormatterInputTypeError on boolean false', function () use (&$format) {
                try {
                    $format(false);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBeFalse();
                    expect($error->actualType)->toBe('boolean');
                }
            });

            it('throws CpfFormatterInputTypeError on boolean true', function () use (&$format) {
                try {
                    $format(true);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBeTrue();
                    expect($error->actualType)->toBe('boolean');
                }
            });

            it('throws CpfFormatterInputTypeError on object', function () use (&$format) {
                $input = (object) [];

                try {
                    $format($input);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBe($input);
                    expect($error->actualType)->toBe('object');
                }
            });

            it('throws CpfFormatterInputTypeError for arrays containing non-strings', function () use (&$format) {
                $input = ['12', 34, '56'];

                try {
                    $format($input);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualInput)->toBe($input);
                }
            });

            it('throws CpfFormatterInputTypeError for recursive arrays without exhausting memory', function () use (&$format) {
                $input = [];
                $input[] = &$input;

                try {
                    $format($input);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualType)->toBeString();
                    expect(is_array($error->actualInput))->toBeTrue();
                }
            });

            it('throws CpfFormatterInputTypeError promptly for arrays with repeated self-references', function () use (&$format) {
                $input = [];

                for ($i = 0; $i < 8; $i++) {
                    $input[$i] = &$input;
                }

                try {
                    $format($input);

                    expect(false)->toBeTrue('expected exception');
                } catch (CpfFormatterInputTypeError $error) {
                    expect($error->expectedType)->toBe('string or string[]');
                    expect($error->actualType)->toBeString();
                    expect(is_array($error->actualInput))->toBeTrue();
                }
            });
        });

        describe('when sanitized input length is not 11', function () use (&$format) {
            $makeOnFail = static function (int $evaluatedLength): Closure {
                return static function (mixed $value, CpfFormatterInputLengthException $error) use ($evaluatedLength): string {
                    expect($error)->toBeInstanceOf(CpfFormatterInputLengthException::class);
                    expect(mb_strlen($error->evaluatedInput, 'UTF-8'))->toBe($evaluatedLength);
                    expect($error->actualInput)->toBe($value);
                    expect($error->expectedLength)->toBe(CpfFormatterOptions::CPF_LENGTH);

                    return 'ERROR: "' . (is_string($value) ? $value : json_encode($value)) . '"';
                };
            };

            it('fails with CpfFormatterInputLengthException on short and long inputs', function () use (&$format, $makeOnFail) {
                $cases = [
                    ['1', 1],
                    ['12', 2],
                    ['123', 3],
                    ['1234', 4],
                    ['12345', 5],
                    ['123456', 6],
                    ['1234567', 7],
                    ['12345678', 8],
                    ['123456789', 9],
                    ['1234567890', 10],
                    ['123456789012', 12],
                    ['1234567890123', 13],
                ];

                foreach ($cases as [$input, $length]) {
                    $result = $format($input, onFail: $makeOnFail($length));

                    expect($result)->toBe('ERROR: "' . $input . '"');
                }
            });

            it('invokes onFail for array input containing malformed UTF-8', function () use (&$format) {
                $input = ["12345\xFF"];

                $result = $format($input, onFail: function (mixed $value, CpfFormatterInputLengthException $error) use ($input): string {
                    expect($error->actualInput)->toBe($input);

                    return 'INVALID';
                });

                expect($result)->toBe('INVALID');
            });

            it('passes the original array input to onFail', function () use (&$format) {
                $input = ['1', '2', '3'];
                $receivedValue = null;

                $result = $format($input, onFail: function (mixed $value, CpfFormatterInputLengthException $error) use ($input, &$receivedValue): string {
                    $receivedValue = $value;

                    expect($error)->toBeInstanceOf(CpfFormatterInputLengthException::class);
                    expect($error->actualInput)->toBe($input);
                    expect($error->evaluatedInput)->toBe('123');

                    return 'INVALID';
                });

                expect($result)->toBe('INVALID');
                expect($receivedValue)->toBe($input);
            });

            it('returns the callback result from onFail', function () use (&$format) {
                $result = $format('abc', onFail: function ($value) {
                    return strtoupper($value);
                });

                expect($result)->toBe('ABC');
            });

            it('returns an empty string from the default onFail callback', function () use (&$format) {
                expect($format('abc'))->toBe('');
            });
        });

        describe('when merging per-call options', function () use (&$format) {
            it('merges named options over instance defaults for that call only', function () {
                $formatter = new CpfFormatter(hidden: true);

                $unmasked = $formatter->format('12345678910', hidden: false);
                $masked = $formatter->format('12345678910');

                expect($unmasked)->toBe('123.456.789-10');
                expect($masked)->toBe('123.***.***-**');
            });

            it('accepts a `CpfFormatterOptions` instance as per-call options', function () use (&$format) {
                $result = $format('12345678910', new CpfFormatterOptions(hidden: true, dotKey: '_'));

                expect($result)->toBe('123_***_***-**');
            });

            it('lets per-call options override named parameters', function () use (&$format) {
                $result = $format(
                    '12345678910',
                    new CpfFormatterOptions(dotKey: '_'),
                    dotKey: '|',
                );

                expect($result)->toBe('123_456_789-10');
            });

            it('does not mutate instance defaults when named options are passed', function () {
                $formatter = new CpfFormatter(dotKey: ' ');

                $formatter->format('12345678910', hidden: true);

                expect($formatter->getOptions()->dotKey)->toBe(' ');
                expect($formatter->getOptions()->hidden)->toBeFalse();
            });

            it('normalizes split hidden range overrides once across named and options arguments', function () {
                $formatter = new CpfFormatter(hidden: true);

                $splitOverrides = $formatter->format(
                    '12345678910',
                    hiddenEnd: 2,
                    options: ['hiddenStart' => 6],
                );
                $singleSource = $formatter->format(
                    '12345678910',
                    options: ['hiddenStart' => 6, 'hiddenEnd' => 2],
                );

                expect($splitOverrides)->toBe('12*.***.*89-10');
                expect($singleSource)->toBe('12*.***.*89-10');
            });

            it('rejects unsupported per-call options containers', function () use (&$format) {
                expect(fn () => $format('12345678910', 'bad'))
                    ->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "options" must be of type CpfFormatterOptions or array. Got string.');
                expect(fn () => $format('12345678910', true))
                    ->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "options" must be of type CpfFormatterOptions or array. Got boolean.');
                expect(fn () => $format('12345678910', new stdClass()))
                    ->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "options" must be of type CpfFormatterOptions or array. Got object.');
            });
        });

        describe('when using `hidden` option', function () use (&$format) {
            $defaultHiddenLength = CpfFormatterOptions::DEFAULT_HIDDEN_END - CpfFormatterOptions::DEFAULT_HIDDEN_START + 1;
            $standardCpfFormatLength = strlen('000.000.000-00');

            it('replaces some digits with "*" when simply `true`', function () use (&$format, $defaultHiddenLength, $standardCpfFormatLength) {
                $result = $format('12345678910', hidden: true);
                $hiddenCount = substr_count($result, '*');

                expect($hiddenCount)->toBe($defaultHiddenLength);
                expect(mb_strlen($result, 'UTF-8'))->toBe($standardCpfFormatLength);
            });

            it('replaces digits with "*" in a given range', function () use (&$format, $standardCpfFormatLength) {
                $result = $format('12345678910', hidden: true, hiddenStart: 3, hiddenEnd: 7);

                expect($result)->toBe('123.***.**9-10');
                expect(mb_strlen($result, 'UTF-8'))->toBe($standardCpfFormatLength);
            });

            it('replaces digits with a custom key', function () use (&$format, $defaultHiddenLength, $standardCpfFormatLength) {
                $result = $format('12345678910', hidden: true, hiddenKey: '#');
                $hiddenCount = substr_count($result, '#');

                expect($result)->not->toContain('*');
                expect($hiddenCount)->toBe($defaultHiddenLength);
                expect(mb_strlen($result, 'UTF-8'))->toBe($standardCpfFormatLength);
            });

            it('replaces digits with a custom zero-width key', function () use (&$format, $defaultHiddenLength, $standardCpfFormatLength) {
                $result = $format('12345678910', hidden: true, hiddenKey: '');

                expect($result)->not->toContain('*');
                expect(mb_strlen($result, 'UTF-8'))->toBe($standardCpfFormatLength - $defaultHiddenLength);
            });

            it('replaces digits with a custom multi-character key', function () use (&$format, $defaultHiddenLength, $standardCpfFormatLength) {
                $result = $format('12345678910', hidden: true, hiddenKey: '[]');
                preg_match_all('/\\[\\]/', $result, $matches);
                $bracketPairs = strlen(implode('', $matches[0])) / 2;

                expect($result)->not->toContain('*');
                expect($bracketPairs)->toBe($defaultHiddenLength);
                expect(mb_strlen($result, 'UTF-8'))->toBe($standardCpfFormatLength + $defaultHiddenLength);
            });

            it('replaces digits from a custom start range', function () use (&$format) {
                $result = $format('80976511061', hidden: true, hiddenStart: 6);

                expect($result)->toBe('809.765.***-**');
            });

            it('replaces digits up to a custom end range', function () use (&$format) {
                $result = $format('80976511061', hidden: true, hiddenEnd: 8);

                expect($result)->toBe('809.***.***-61');
            });

            it('replaces digits within a start and end range', function () use (&$format) {
                $result = $format('80976511061', hidden: true, hiddenStart: 0, hiddenEnd: 8);

                expect($result)->toBe('***.***.***-61');
            });

            it('swaps reversed range values', function () use (&$format) {
                $result = $format('80976511061', hidden: true, hiddenStart: 9, hiddenEnd: 3);

                expect($result)->toBe('809.***.***-*1');
            });

            it('replaces digits with a custom key and range', function () use (&$format) {
                $result = $format('80976511061', hidden: true, hiddenKey: '#', hiddenStart: 6);

                expect($result)->toBe('809.765.###-##');
            });

            it('throws CpfFormatterOptionsHiddenRangeInvalidException for start below zero', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', hidden: true, hiddenStart: -1);
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class);
            });

            it('throws CpfFormatterOptionsHiddenRangeInvalidException for start above 10', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', hidden: true, hiddenStart: 11);
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class);
            });

            it('throws CpfFormatterOptionsHiddenRangeInvalidException for end below zero', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', hidden: true, hiddenEnd: -1);
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class);
            });

            it('throws CpfFormatterOptionsHiddenRangeInvalidException for end above 10', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', hidden: true, hiddenEnd: 11);
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class);
            });

            it('throws CpfFormatterOptionsForbiddenKeyCharacterException for a forbidden hidden key', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', hidden: true, hiddenKey: CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS[0]);
                })->toThrow(CpfFormatterOptionsForbiddenKeyCharacterException::class);
            });
        });

        describe('when option types are invalid', function () use (&$format) {
            it('throws CpfFormatterOptionsTypeError when onFail is not callable', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', onFail: 'testing');
                })->toThrow(CpfFormatterOptionsTypeError::class);
            });

            it('throws CpfFormatterOptionsTypeError when hiddenKey is not a string', function () use (&$format) {
                expect(function () use (&$format) {
                    $format('12345678910', hiddenKey: 123);
                })->toThrow(CpfFormatterOptionsTypeError::class);
            });
        });

        describe('when customizing punctuation', function () use (&$format) {
            it('replaces dots with a custom key', function () use (&$format) {
                $result = $format('12345678910', dotKey: ' ');

                expect($result)->toBe('123 456 789-10');
            });

            it('replaces dots with a custom zero-width key', function () use (&$format) {
                expect($format('12345678910', dotKey: ''))->toBe('123456789-10');
            });

            it('replaces dots with a custom multi-character key', function () use (&$format) {
                $result = $format('12345678910', dotKey: '[]');

                expect($result)->toBe('123[]456[]789-10');
            });

            it('replaces dash with a custom key', function () use (&$format) {
                $result = $format('12345678910', dashKey: '_');

                expect($result)->toBe('123.456.789_10');
            });

            it('replaces dash with a custom zero-width key', function () use (&$format) {
                $result = $format('12345678910', dashKey: '');

                expect($result)->toBe('123.456.78910');
            });

            it('replaces dash with a custom multi-character key', function () use (&$format) {
                $result = $format('12345678910', dashKey: ' dv ');

                expect($result)->toBe('123.456.789 dv 10');
            });

            it('uses dash key as a dot delimiter', function () use (&$format) {
                $result = $format('80976511061', dashKey: '.');

                expect($result)->toBe('809.765.110.61');
            });

            it('removes all delimiters', function () use (&$format) {
                $result = $format('809.765.110-61', dotKey: '', dashKey: '');

                expect($result)->toBe('80976511061');
            });
        });

        describe('when using `escape` option ', function () use (&$format) {
            it('escapes HTML special characters', function () use (&$format) {
                $result = $format('12345678910', dotKey: '&', dashKey: '<>', escape: true);

                expect($result)->toBe('123&amp;456&amp;789&lt;&gt;10');
            });

            it('escapes angle-bracket delimiters', function () use (&$format) {
                $result = $format('80976511061', dotKey: '<', dashKey: '>', escape: true);

                expect($result)->toBe('809&lt;765&lt;110&gt;61');
            });
        });

        describe('when using `encode` option ', function () use (&$format) {
            it('URL-encodes the result', function () use (&$format) {
                $result = $format('12345678910', dashKey: '/', encode: true);

                expect($result)->toBe('123.456.789%2F10');
            });
        });

        describe('edge cases', function () use (&$format) {
            it('replaces `hiddenKey`, `dotKey` and `dashKey` use multi-characters value', function () use (&$format) {
                $result = $format(
                    '12345678910',
                    hidden: true,
                    hiddenStart: 3,
                    hiddenEnd: 7,
                    hiddenKey: '[*]',
                    dotKey: '[.]',
                    dashKey: '[-]',
                );

                expect($result)->toBe('123[.][*][*][*][.][*][*]9[-]10');
            });
        });
    });
});
