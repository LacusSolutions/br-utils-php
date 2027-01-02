<?php

declare(strict_types=1);

namespace Lacus;

use Closure;
use InvalidArgumentException;
use Lacus\BrUtils\Cnpj\CnpjFormatterOptions;
use Lacus\BrUtils\Cnpj\CnpjGeneratorOptions;
use Lacus\BrUtils\Cnpj\CnpjUtils;
use Lacus\BrUtils\Cnpj\CnpjValidatorOptions;
use Lacus\BrUtils\Cnpj\Enums\CnpjType;
use Lacus\BrUtils\Cnpj\Enums\CnpjValidationType;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjFormatterOptionsTypeError;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjGeneratorOptionsTypeError;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjGeneratorOptionTypeInvalidException;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjValidatorOptionsTypeError;
use Lacus\BrUtils\Cnpj\Exceptions\CnpjValidatorOptionTypeInvalidException;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Lacus\BrUtils\Cpf\CpfUtils;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsForbiddenKeyCharacterException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsHiddenRangeInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterOptionsTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;

/**
 * Utility class for Brazilian-related data, like CPF (Cadastro de Pessoa
 * Física) and CNPJ (Cadastro Nacional da Pessoa Jurídica). Provides a unified
 * interface for formatting, generating, and validating data.
 *
 * @property-read CpfUtils $cpf
 * @property-read CnpjUtils $cnpj
 */
class BrUtils
{
    private CpfUtils $cpfUtils;
    private CnpjUtils $cnpjUtils;

    /**
     * Creates a new instance with configurable CPF and CNPJ utilities.
     *
     * Each `$cpf` / `$cnpj` argument accepts either a pre-built utils instance
     * or a configuration array spread into the corresponding utils
     * constructor. Within that array, each resource key (`formatter`,
     * `generator` and `validator` for CNPJ) accepts either an options object
     * or an associative array of option values.
     *
     * @param CpfUtils|array{
     *     formatter?: CpfFormatterOptions|array{
     *         hidden?: bool|null,
     *         hiddenKey?: string|null,
     *         hiddenStart?: int|null,
     *         hiddenEnd?: int|null,
     *         dotKey?: string|null,
     *         dashKey?: string|null,
     *         escape?: bool|null,
     *         encode?: bool|null,
     *         onFail?: (Closure(mixed, CpfFormatterException): string)|null,
     *     },
     *     generator?: CpfGeneratorOptions|array{
     *         format?: bool|null,
     *         prefix?: string|null,
     *     },
     * } $cpf
     * @param CnpjUtils|array{
     *     formatter?: CnpjFormatterOptions|array{
     *         hidden?: bool|null,
     *         hiddenKey?: string|null,
     *         hiddenStart?: int|null,
     *         hiddenEnd?: int|null,
     *         dotKey?: string|null,
     *         slashKey?: string|null,
     *         dashKey?: string|null,
     *         escape?: bool|null,
     *         encode?: bool|null,
     *         onFail?: (Closure(mixed, CnpjFormatterException): string)|null,
     *     },
     *     generator?: CnpjGeneratorOptions|array{
     *         format?: bool|null,
     *         prefix?: string|null,
     *         type?: CnpjType|null,
     *     },
     *     validator?: CnpjValidatorOptions|array{
     *         caseSensitive?: bool|null,
     *         type?: CnpjValidationType|'alphanumeric'|'numeric'|null,
     *     },
     * } $cnpj
     *
     * @throws CpfFormatterOptionsTypeError If any CPF formatter option has an invalid type.
     * @throws CpfFormatterOptionsHiddenRangeInvalidException If any CPF `hiddenStart` or
     *     `hiddenEnd` is out of valid range.
     * @throws CpfFormatterOptionsForbiddenKeyCharacterException If any CPF key option
     *     contains a disallowed character.
     * @throws CpfGeneratorOptionsTypeError If any CPF generator option has an invalid type.
     * @throws CpfGeneratorOptionPrefixInvalidException If the CPF `prefix` option contains
     *     an invalid combination of digits.
     * @throws CnpjFormatterOptionsTypeError If any CNPJ formatter option has an invalid type.
     * @throws CnpjFormatterOptionsHiddenRangeInvalidException If any CNPJ `hiddenStart` or
     *     `hiddenEnd` is out of valid range.
     * @throws CnpjFormatterOptionsForbiddenKeyCharacterException If any CNPJ key option
     *     contains a disallowed character.
     * @throws CnpjGeneratorOptionsTypeError If any CNPJ generator option has an invalid type.
     * @throws CnpjGeneratorOptionPrefixInvalidException If the CNPJ `prefix` option contains
     *     an invalid combination of characters.
     * @throws CnpjGeneratorOptionTypeInvalidException If the CNPJ `type` option is not one of
     *     the allowed values.
     * @throws CnpjValidatorOptionsTypeError If any CNPJ validator option has an invalid type.
     * @throws CnpjValidatorOptionTypeInvalidException If the CNPJ `type` option is not one of
     *     the allowed values.
     */
    public function __construct(
        CpfUtils|array $cpf = [],
        CnpjUtils|array $cnpj = [],
    ) {
        $this->cpfUtils = $cpf instanceof CpfUtils
            ? $cpf
            : new CpfUtils(...$cpf);
        $this->cnpjUtils = $cnpj instanceof CnpjUtils
            ? $cnpj
            : new CnpjUtils(...$cnpj);
    }

    /**
     * Property-style access to the data-related utils.
     */
    public function __get(string $name): mixed
    {
        return match ($name) {
            'cpf'   => $this->getCpfUtils(),
            'cnpj'  => $this->getCnpjUtils(),
            default => throw new InvalidArgumentException("Unknown property: {$name}"),
        };
    }

    /**
     * Returns the CPF utilities instance.
     */
    public function getCpfUtils(): CpfUtils
    {
        return $this->cpfUtils;
    }

    /**
     * Returns the CNPJ utilities instance.
     */
    public function getCnpjUtils(): CnpjUtils
    {
        return $this->cnpjUtils;
    }
}
