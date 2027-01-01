<?php

declare(strict_types=1);

namespace Lacus\BrUtils\Tests\Cpf;

use Closure;
use InvalidArgumentException;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputLengthException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;
use ReflectionMethod;

describe('CpfFormatterOptions', function () {
    $defaultParameters = [
        'hidden' => CpfFormatterOptions::DEFAULT_HIDDEN,
        'hiddenKey' => CpfFormatterOptions::DEFAULT_HIDDEN_KEY,
        'hiddenStart' => CpfFormatterOptions::DEFAULT_HIDDEN_START,
        'hiddenEnd' => CpfFormatterOptions::DEFAULT_HIDDEN_END,
        'dotKey' => CpfFormatterOptions::DEFAULT_DOT_KEY,
        'dashKey' => CpfFormatterOptions::DEFAULT_DASH_KEY,
        'escape' => CpfFormatterOptions::DEFAULT_ESCAPE,
        'encode' => CpfFormatterOptions::DEFAULT_ENCODE,
        'onFail' => CpfFormatterOptions::getDefaultOnFail(),
    ];

    describe('constructor', function () use ($defaultParameters) {
        describe('when called with no parameters', function () use ($defaultParameters) {
            it('sets all options to default values', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions();

                expect($options->getAll())->toBe($defaultParameters);
            });
        });

        describe('when called with all parameters with null values', function () use ($defaultParameters) {
            it('sets all options to default values', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(
                    hidden: null,
                    hiddenKey: null,
                    hiddenStart: null,
                    hiddenEnd: null,
                    dotKey: null,
                    dashKey: null,
                    escape: null,
                    encode: null,
                    onFail: null,
                );

                expect($options->getAll())->toBe($defaultParameters);
            });
        });

        describe('when called with all parameters', function () {
            it('sets all options to the provided values', function () {
                $parameters = [
                    'hidden' => true,
                    'hiddenKey' => '#',
                    'hiddenStart' => 1,
                    'hiddenEnd' => 8,
                    'dotKey' => '|',
                    'dashKey' => '~',
                    'escape' => true,
                    'encode' => true,
                    'onFail' => function (mixed $value): string {
                        return 'ERROR: ' . strval($value);
                    },
                ];

                $options = new CpfFormatterOptions(...$parameters);

                expect($options->getAll())->toBe($parameters);
            });
        });

        describe('when called with some parameters', function () use ($defaultParameters) {
            it('sets only the provided non-nullish values', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(
                    hidden: true,
                    hiddenKey: '#',
                    hiddenStart: null,
                    hiddenEnd: null,
                    escape: true,
                    encode: false,
                    onFail: null,
                );

                expect($options->getAll())->toBe([
                    ...$defaultParameters,
                    'hidden' => true,
                    'hiddenKey' => '#',
                    'escape' => true,
                    'encode' => false,
                ]);
            });
        });

        describe('when called with overrides parameters', function () {
            it('uses last param option with 2 params', function () {
                $options = new CpfFormatterOptions(
                    overrides: [
                        ['hiddenKey' => '#'],
                        ['hiddenKey' => 'X'],
                    ],
                );

                expect($options->hiddenKey)->toBe('X');
            });

            it('uses last param option with 1 array and 1 object instance', function () {
                $options = new CpfFormatterOptions(
                    overrides: [
                        ['hiddenKey' => '#'],
                        new CpfFormatterOptions(hiddenKey: 'X'),
                    ],
                );

                expect($options->hiddenKey)->toBe('X');
            });

            it('uses last param option with 5 params', function () {
                $options = new CpfFormatterOptions(
                    overrides: [
                        ['hiddenKey' => '.'],
                        new CpfFormatterOptions(hiddenKey: '_'),
                        ['hiddenKey' => '#'],
                        new CpfFormatterOptions(hiddenKey: 'X'),
                        ['hiddenKey' => '@'],
                    ],
                );

                expect($options->hiddenKey)->toBe('@');
            });

            it('ignores null override entries', function () {
                $options = new CpfFormatterOptions(
                    hiddenKey: '#',
                    overrides: [null, null],
                );

                expect($options->hiddenKey)->toBe('#');
            });

            it('merges split hidden range overrides before normalizing', function () {
                $options = new CpfFormatterOptions(
                    overrides: [
                        ['hiddenEnd' => 2],
                        ['hiddenStart' => 6],
                    ],
                );

                expect($options->hiddenStart)->toBe(2);
                expect($options->hiddenEnd)->toBe(6);
            });

            it('preserves a named endpoint when an override changes the other endpoint', function () {
                $options = new CpfFormatterOptions(
                    hidden: true,
                    hiddenEnd: 2,
                    overrides: [
                        ['hiddenStart' => 6],
                    ],
                );

                expect($options->hiddenStart)->toBe(2);
                expect($options->hiddenEnd)->toBe(6);
            });
        });
    });

    describe('recursive option values', function () {
        it('throws CpfFormatterOptionsTypeError promptly for self-referencing arrays', function () {
            $cycle = [];
            $cycle[0] = &$cycle;

            expect(function () use ($cycle) {
                new CpfFormatterOptions(hiddenKey: $cycle);
            })->toThrow(CpfFormatterOptionsTypeError::class);
        });
    });

    describe('`hidden` property', function () use ($defaultParameters) {
        describe('when setting to a boolean value', function () {
            it('sets `hidden` to `true`', function () {
                $options = new CpfFormatterOptions(hidden: false);

                $options->hidden = true;

                expect($options->hidden)->toBeTrue();
            });

            it('sets `hidden` to `false`', function () {
                $options = new CpfFormatterOptions(hidden: true);

                $options->hidden = false;

                expect($options->hidden)->toBeFalse();
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(hidden: !CpfFormatterOptions::DEFAULT_HIDDEN);

                $options->hidden = null;

                expect($options->hidden)->toBe($defaultParameters['hidden']);
            });
        });

        describe('when setting to a non-boolean value', function () {
            it('coerces object value to `true`', function () {
                $options = new CpfFormatterOptions(hidden: false);

                $options->hidden = (object) ['not' => 'a boolean'];

                expect($options->hidden)->toBeTrue();
            });

            it('coerces truthy string value to `true`', function () {
                $options = new CpfFormatterOptions(hidden: false);

                $options->hidden = 'not a boolean';

                expect($options->hidden)->toBeTrue();
            });

            it('coerces truthy number value to `true`', function () {
                $options = new CpfFormatterOptions(hidden: false);

                $options->hidden = 123;

                expect($options->hidden)->toBeTrue();
            });

            it('coerces empty string value to `false`', function () {
                $options = new CpfFormatterOptions(hidden: false);

                $options->hidden = '';

                expect($options->hidden)->toBeFalse();
            });

            it('coerces zero number value to `false`', function () {
                $options = new CpfFormatterOptions(hidden: false);

                $options->hidden = 0;

                expect($options->hidden)->toBeFalse();
            });
        });
    });

    describe('`hiddenKey` property', function () use ($defaultParameters) {
        describe('when setting to a string value', function () {
            it('sets `hiddenKey` to the provided value', function () {
                $options = new CpfFormatterOptions(hiddenKey: '*');

                $options->hiddenKey = 'X';

                expect($options->hiddenKey)->toBe('X');
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(hiddenKey: '#');

                $options->hiddenKey = null;

                expect($options->hiddenKey)->toBe($defaultParameters['hiddenKey']);
            });
        });

        describe('when setting to a non-string value', function () {
            it('throws CpfFormatterOptionsTypeError with an object', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenKey = (object) ['not' => 'a string'];
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenKey" must be of type string. Got object.');
            });

            it('throws CpfFormatterOptionsTypeError with a number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenKey = 123;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenKey" must be of type string. Got integer number.');
            });

            it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenKey = true;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenKey" must be of type string. Got boolean.');
            });
        });

        describe('when setting to a string containing a forbidden character', function () {
            it('throws CpfFormatterOptionsForbiddenKeyCharacterException with %s', function (string $forbiddenChar) {
                $options = new CpfFormatterOptions();
                $forbiddenCharsQuoted = '"' . implode('", "', CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS) . '"';

                $msg = 'Value "' . $forbiddenChar . '" for CPF formatting option "hiddenKey" contains disallowed characters (' . $forbiddenCharsQuoted . ').';

                expect(function () use ($options, $forbiddenChar) {
                    $options->hiddenKey = $forbiddenChar;
                })->toThrow(CpfFormatterOptionsForbiddenKeyCharacterException::class, $msg);
            })->with(CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS);
        });
    });

    describe('`hiddenStart` property', function () use ($defaultParameters) {
        describe('when setting to a number value', function () {
            it('sets `hiddenStart` to the provided value', function () {
                $options = new CpfFormatterOptions(hiddenStart: 0);

                $options->hiddenStart = 1;

                expect($options->hiddenStart)->toBe(1);
            });
        });

        describe('when setting to an invalid number value range', function () {
            it('throws CpfFormatterOptionsHiddenRangeInvalidException with a negative number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenStart = -1;
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenStart" must be an integer between 0 and 10. Got -1.');
            });

            it('throws CpfFormatterOptionsHiddenRangeInvalidException with a number greater than 10', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenStart = 11;
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenStart" must be an integer between 0 and 10. Got 11.');
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(hiddenStart: 0);

                $options->hiddenStart = null;

                expect($options->hiddenStart)->toBe($defaultParameters['hiddenStart']);
            });
        });

        describe('when setting to a non-integer value', function () {
            it('throws CpfFormatterOptionsTypeError with an object', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenStart = (object) ['not' => 'a number'];
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got object.');
            });

            it('throws CpfFormatterOptionsTypeError with a string', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenStart = 'not a number';
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got string.');
            });

            it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenStart = true;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got boolean.');
            });

            it('throws CpfFormatterOptionsTypeError with a float number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenStart = 1.5;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got float number.');
            });
        });
    });

    describe('`hiddenEnd` property', function () use ($defaultParameters) {
        describe('when setting to a number value', function () {
            it('sets `hiddenEnd` to the provided value', function () {
                $options = new CpfFormatterOptions(hiddenEnd: 10);

                $options->hiddenEnd = 9;

                expect($options->hiddenEnd)->toBe(9);
            });
        });

        describe('when setting to an invalid number value range', function () {
            it('throws CpfFormatterOptionsHiddenRangeInvalidException with a negative number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenEnd = -1;
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenEnd" must be an integer between 0 and 10. Got -1.');
            });

            it('throws CpfFormatterOptionsHiddenRangeInvalidException with a number greater than 10', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenEnd = 11;
                })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenEnd" must be an integer between 0 and 10. Got 11.');
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(hiddenEnd: 0);

                $options->hiddenEnd = null;

                expect($options->hiddenEnd)->toBe($defaultParameters['hiddenEnd']);
            });
        });

        describe('when setting to a non-integer value', function () {
            it('throws CpfFormatterOptionsTypeError with an object', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenEnd = (object) ['not' => 'a number'];
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got object.');
            });

            it('throws CpfFormatterOptionsTypeError with a string', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenEnd = 'not a number';
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got string.');
            });

            it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenEnd = true;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got boolean.');
            });

            it('throws CpfFormatterOptionsTypeError with a float number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->hiddenEnd = 1.5;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got float number.');
            });
        });
    });

    describe('`dotKey` property', function () use ($defaultParameters) {
        describe('when setting to a string value', function () {
            it('sets `dotKey` to the provided value', function () {
                $options = new CpfFormatterOptions(dotKey: '.');

                $options->dotKey = '_';

                expect($options->dotKey)->toBe('_');
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(dotKey: '_');

                $options->dotKey = null;

                expect($options->dotKey)->toBe($defaultParameters['dotKey']);
            });
        });

        describe('when setting to a non-string value', function () {
            it('throws CpfFormatterOptionsTypeError with an object', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->dotKey = (object) ['not' => 'a string'];
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "dotKey" must be of type string. Got object.');
            });

            it('throws CpfFormatterOptionsTypeError with a number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->dotKey = 123;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "dotKey" must be of type string. Got integer number.');
            });

            it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->dotKey = true;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "dotKey" must be of type string. Got boolean.');
            });
        });

        describe('when setting to a string containing a forbidden key character', function () {
            it('throws CpfFormatterOptionsForbiddenKeyCharacterException with %s', function (string $forbiddenChar) {
                $options = new CpfFormatterOptions();
                $forbiddenCharsQuoted = '"' . implode('", "', CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS) . '"';

                $msg = 'Value "' . $forbiddenChar . '" for CPF formatting option "dotKey" contains disallowed characters (' . $forbiddenCharsQuoted . ').';

                expect(function () use ($options, $forbiddenChar) {
                    $options->dotKey = $forbiddenChar;
                })->toThrow(CpfFormatterOptionsForbiddenKeyCharacterException::class, $msg);
            })->with(CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS);
        });
    });

    describe('`dashKey` property', function () use ($defaultParameters) {
        describe('when setting to a string value', function () {
            it('sets `dashKey` to the provided value', function () {
                $options = new CpfFormatterOptions(dashKey: '.');

                $options->dashKey = '_';

                expect($options->dashKey)->toBe('_');
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(dashKey: '_');

                $options->dashKey = null;

                expect($options->dashKey)->toBe($defaultParameters['dashKey']);
            });
        });

        describe('when setting to a non-string value', function () {
            it('throws CpfFormatterOptionsTypeError with an object', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->dashKey = (object) ['not' => 'a string'];
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "dashKey" must be of type string. Got object.');
            });

            it('throws CpfFormatterOptionsTypeError with a number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->dashKey = 123;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "dashKey" must be of type string. Got integer number.');
            });

            it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->dashKey = true;
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "dashKey" must be of type string. Got boolean.');
            });
        });

        describe('when setting to a string containing a forbidden key character', function () {
            it('throws CpfFormatterOptionsForbiddenKeyCharacterException with %s', function (string $forbiddenChar) {
                $options = new CpfFormatterOptions();
                $forbiddenCharsQuoted = '"' . implode('", "', CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS) . '"';

                $msg = 'Value "' . $forbiddenChar . '" for CPF formatting option "dashKey" contains disallowed characters (' . $forbiddenCharsQuoted . ').';

                expect(function () use ($options, $forbiddenChar) {
                    $options->dashKey = $forbiddenChar;
                })->toThrow(CpfFormatterOptionsForbiddenKeyCharacterException::class, $msg);
            })->with(CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS);
        });
    });

    describe('`escape` property', function () use ($defaultParameters) {
        describe('when setting to a boolean value', function () {
            it('sets `escape` to `true`', function () {
                $options = new CpfFormatterOptions(escape: false);

                $options->escape = true;

                expect($options->escape)->toBeTrue();
            });

            it('sets `escape` to `false`', function () {
                $options = new CpfFormatterOptions(escape: true);

                $options->escape = false;

                expect($options->escape)->toBeFalse();
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(escape: !CpfFormatterOptions::DEFAULT_ESCAPE);

                $options->escape = null;

                expect($options->escape)->toBe($defaultParameters['escape']);
            });
        });

        describe('when setting to a non-boolean value', function () {
            it('coerces object value to `true`', function () {
                $options = new CpfFormatterOptions(escape: false);

                $options->escape = (object) ['not' => 'a boolean'];

                expect($options->escape)->toBeTrue();
            });

            it('coerces truthy string value to `true`', function () {
                $options = new CpfFormatterOptions(escape: false);

                $options->escape = 'not a boolean';

                expect($options->escape)->toBeTrue();
            });

            it('coerces truthy number value to `true`', function () {
                $options = new CpfFormatterOptions(escape: false);

                $options->escape = 123;

                expect($options->escape)->toBeTrue();
            });

            it('coerces empty string value to `false`', function () {
                $options = new CpfFormatterOptions(escape: false);

                $options->escape = '';

                expect($options->escape)->toBeFalse();
            });

            it('coerces zero number value to `false`', function () {
                $options = new CpfFormatterOptions(escape: false);

                $options->escape = 0;

                expect($options->escape)->toBeFalse();
            });
        });
    });

    describe('`encode` property', function () use ($defaultParameters) {
        describe('when setting to a boolean value', function () {
            it('sets `encode` to `true`', function () {
                $options = new CpfFormatterOptions(encode: false);

                $options->encode = true;

                expect($options->encode)->toBeTrue();
            });

            it('sets `encode` to `false`', function () {
                $options = new CpfFormatterOptions(encode: true);

                $options->encode = false;

                expect($options->encode)->toBeFalse();
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default value for `null`', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions(encode: !CpfFormatterOptions::DEFAULT_ENCODE);

                $options->encode = null;

                expect($options->encode)->toBe($defaultParameters['encode']);
            });
        });

        describe('when setting to a non-boolean value', function () {
            it('coerces object value to `true`', function () {
                $options = new CpfFormatterOptions(encode: false);

                $options->encode = (object) ['not' => 'a boolean'];

                expect($options->encode)->toBeTrue();
            });

            it('coerces truthy string value to `true`', function () {
                $options = new CpfFormatterOptions(encode: false);

                $options->encode = 'not a boolean';

                expect($options->encode)->toBeTrue();
            });

            it('coerces truthy number value to `true`', function () {
                $options = new CpfFormatterOptions(encode: false);

                $options->encode = 123;

                expect($options->encode)->toBeTrue();
            });

            it('coerces empty string value to `false`', function () {
                $options = new CpfFormatterOptions(encode: false);

                $options->encode = '';

                expect($options->encode)->toBeFalse();
            });

            it('coerces zero number value to `false`', function () {
                $options = new CpfFormatterOptions(encode: false);

                $options->encode = 0;

                expect($options->encode)->toBeFalse();
            });
        });
    });

    describe('`onFail` property', function () use ($defaultParameters) {
        describe('when using the default callback value', function () {
            it('returns empty string', function () {
                $exception = new CpfFormatterInputLengthException('abc', 'abc', 11);

                $result = (CpfFormatterOptions::getDefaultOnFail())('some value', $exception);

                expect($result)->toBe('');
            });
        });

        describe('when setting to a callable value', function () {
            it('sets `onFail` to the provided callback', function () {
                $callback = function (mixed $value, CpfFormatterException $e): string {
                    return 'ERROR: ' . strval($value);
                };
                $options = new CpfFormatterOptions();

                $options->onFail = $callback;

                expect($options->onFail)->toBe($callback);
            });
        });

        describe('when setting to a nullish value', function () use ($defaultParameters) {
            it('sets default callback for `null`', function () use ($defaultParameters) {
                $callback = function (mixed $value, CpfFormatterException $e): string {
                    return 'ERROR: ' . strval($value);
                };
                $options = new CpfFormatterOptions(onFail: $callback);

                $options->__set('onFail', null);

                expect($options->onFail)->toBe($defaultParameters['onFail']);
            });
        });

        describe('when setting to a non-callable value', function () {
            it('throws CpfFormatterOptionsTypeError with an object', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->onFail = (object) ['not' => 'a function'];
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "onFail" must be of type function. Got object.');
            });

            it('throws CpfFormatterOptionsTypeError with a string', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->onFail = 'not a function';
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "onFail" must be of type function. Got string.');
            });

            it('throws CpfFormatterOptionsTypeError with a number', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->__set('onFail', 123);
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "onFail" must be of type function. Got integer number.');
            });

            it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                $options = new CpfFormatterOptions();

                expect(function () use ($options) {
                    $options->__set('onFail', true);
                })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "onFail" must be of type function. Got boolean.');
            });
        });
    });

    describe('`getAll` method', function () {
        it('returns the all properties with expected types', function () {
            $all = (new CpfFormatterOptions())->getAll();

            expect($all['hidden'])->toBeBool();
            expect($all['hiddenKey'])->toBeString();
            expect($all['hiddenStart'])->toBeInt();
            expect($all['hiddenEnd'])->toBeInt();
            expect($all['dotKey'])->toBeString();
            expect($all['dashKey'])->toBeString();
            expect($all['escape'])->toBeBool();
            expect($all['encode'])->toBeBool();
            expect($all['onFail'])->toBeInstanceOf(Closure::class);
        });
    });

    describe('`set` method', function () {
        it('updates multiple options and returns the same instance', function () {
            $options = new CpfFormatterOptions();

            $result = $options->set(
                hidden: true,
                hiddenKey: '#',
                dotKey: '|',
                encode: true,
            );

            expect($result)->toBe($options);
            expect($options->hidden)->toBeTrue();
            expect($options->hiddenKey)->toBe('#');
            expect($options->dotKey)->toBe('|');
            expect($options->encode)->toBeTrue();
        });

        it('keeps current values for options not provided', function () {
            $options = new CpfFormatterOptions(
                hidden: true,
                hiddenKey: '#',
                hiddenStart: 1,
                hiddenEnd: 8,
                dotKey: '|',
                dashKey: '~',
                escape: true,
                encode: true,
            );

            $options->set();

            expect($options->hidden)->toBeTrue();
            expect($options->hiddenKey)->toBe('#');
            expect($options->hiddenStart)->toBe(1);
            expect($options->hiddenEnd)->toBe(8);
            expect($options->dotKey)->toBe('|');
            expect($options->dashKey)->toBe('~');
            expect($options->escape)->toBeTrue();
            expect($options->encode)->toBeTrue();
        });
    });

    describe('property-style access', function () {
        it('throws InvalidArgumentException for unknown properties', function () {
            $options = new CpfFormatterOptions();

            expect(function () use ($options) {
                return $options->__get('unknownOption');
            })->toThrow(InvalidArgumentException::class, 'Unknown property: unknownOption');

            expect(function () use ($options) {
                $options->__set('unknownOption', 'value');
            })->toThrow(InvalidArgumentException::class, 'Unknown property: unknownOption');
        });
    });

    describe('`setHiddenRange` method', function () use ($defaultParameters) {
        describe('when called with valid values', function () {
            it('sets `hiddenStart` and `hiddenEnd` to the provided values', function () {
                $options = new CpfFormatterOptions();

                $options->setHiddenRange(0, 10);

                expect($options->hiddenStart)->toBe(0);
                expect($options->hiddenEnd)->toBe(10);
            });

            describe('and `hiddenStart` is equal to `hiddenEnd`', function () {
                it('sets `hiddenStart` and `hiddenEnd` with 0 accordingly', function () {
                    $options = new CpfFormatterOptions();

                    $options->setHiddenRange(0, 0);

                    expect($options->hiddenStart)->toBe(0);
                    expect($options->hiddenEnd)->toBe(0);
                });

                it('sets `hiddenStart` and `hiddenEnd` with 10 accordingly', function () {
                    $options = new CpfFormatterOptions();

                    $options->setHiddenRange(10, 10);

                    expect($options->hiddenStart)->toBe(10);
                    expect($options->hiddenEnd)->toBe(10);
                });
            });

            describe('and `hiddenStart` is greater than `hiddenEnd`', function () {
                it('automatically swaps start and end values', function () {
                    $options = new CpfFormatterOptions();

                    $options->setHiddenRange(8, 2);

                    expect($options->hiddenStart)->toBe(2);
                    expect($options->hiddenEnd)->toBe(8);
                });
            });
        });

        describe('when called with nullish values', function () use ($defaultParameters) {
            it('sets default values for `null` in both fields', function () use ($defaultParameters) {
                $options = new CpfFormatterOptions();

                $options->setHiddenRange(null, null);

                expect($options->hiddenStart)->toBe($defaultParameters['hiddenStart']);
                expect($options->hiddenEnd)->toBe($defaultParameters['hiddenEnd']);
            });

            describe('when setting `hiddenStart` to a nullish value', function () use ($defaultParameters) {
                it('sets default value for `null`', function () use ($defaultParameters) {
                    $options = new CpfFormatterOptions(hiddenStart: 0);

                    $options->setHiddenRange(null, 10);

                    expect($options->hiddenStart)->toBe($defaultParameters['hiddenStart']);
                    expect($options->hiddenEnd)->toBe(10);
                });
            });

            describe('when setting `hiddenEnd` to a nullish value', function () use ($defaultParameters) {
                it('sets default value for `null`', function () use ($defaultParameters) {
                    $options = new CpfFormatterOptions(hiddenEnd: 0);

                    $options->setHiddenRange(0, null);

                    expect($options->hiddenStart)->toBe(0);
                    expect($options->hiddenEnd)->toBe($defaultParameters['hiddenEnd']);
                });
            });
        });

        describe('when called with invalid values', function () {
            describe('when setting `hiddenStart` to an invalid number value range', function () {
                it('throws CpfFormatterOptionsHiddenRangeInvalidException with a negative number', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        $options->setHiddenRange(-1, 10);
                    })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenStart" must be an integer between 0 and 10. Got -1.');
                });

                it('throws CpfFormatterOptionsHiddenRangeInvalidException with a number greater than 10', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        $options->setHiddenRange(11, 10);
                    })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenStart" must be an integer between 0 and 10. Got 11.');
                });
            });

            describe('when setting `hiddenEnd` to an invalid number value range', function () {
                it('throws CpfFormatterOptionsHiddenRangeInvalidException with a negative number', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        $options->setHiddenRange(0, -1);
                    })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenEnd" must be an integer between 0 and 10. Got -1.');
                });

                it('throws CpfFormatterOptionsHiddenRangeInvalidException with a number greater than 10', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        $options->setHiddenRange(0, 11);
                    })->toThrow(CpfFormatterOptionsHiddenRangeInvalidException::class, 'CPF formatting option "hiddenEnd" must be an integer between 0 and 10. Got 11.');
                });
            });

            describe('when setting `hiddenStart` to a non-integer value', function () {
                /**
                 * Invokes {@see CpfFormatterOptions::setHiddenRange} with `mixed` arguments so intentional
                 * invalid-type tests do not trip static analysis (the method body still validates at runtime).
                 */
                function cpf_formatter_invoke_set_hidden_range(CpfFormatterOptions $options, mixed $hiddenStart, mixed $hiddenEnd): mixed
                {
                    $reflectedMethod = new ReflectionMethod(CpfFormatterOptions::class, 'setHiddenRange');

                    return $reflectedMethod->invoke($options, $hiddenStart, $hiddenEnd);
                }

                it('throws CpfFormatterOptionsTypeError with an object', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, (object) ['not' => 'a number'], 10);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got object.');
                });

                it('throws CpfFormatterOptionsTypeError with a string', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, 'not a number', 10);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got string.');
                });

                it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, true, 10);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got boolean.');
                });

                it('throws CpfFormatterOptionsTypeError with a float number', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, 1.5, 10);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenStart" must be of type integer. Got float number.');
                });
            });

            describe('when setting `hiddenEnd` to a non-integer value', function () {
                it('throws CpfFormatterOptionsTypeError with an object', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, 0, (object) ['not' => 'a number']);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got object.');
                });

                it('throws CpfFormatterOptionsTypeError with a string', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, 0, 'not a number');
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got string.');
                });

                it('throws CpfFormatterOptionsTypeError with a boolean', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, 0, true);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got boolean.');
                });

                it('throws CpfFormatterOptionsTypeError with a float number', function () {
                    $options = new CpfFormatterOptions();

                    expect(function () use ($options) {
                        cpf_formatter_invoke_set_hidden_range($options, 0, 1.5);
                    })->toThrow(CpfFormatterOptionsTypeError::class, 'CPF formatting option "hiddenEnd" must be of type integer. Got float number.');
                });
            });
        });
    });
});
