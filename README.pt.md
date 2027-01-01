![cpf-gen para PHP](https://br-utils.vercel.app/img/cover_cpf-gen.jpg)

> 🌎 [Access documentation in English](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.md)

Utilitário em PHP para gerar CPF (Cadastro de Pessoa Física) válido.

## Recursos

- ✅ **Geração de CPF numérico**: Gera valores de CPF com 11 dígitos e dígitos verificadores numéricos
- ✅ **API de opções flexível**: Use argumentos nomeados ou uma instância de `CpfGeneratorOptions`
- ✅ **Prefixo base configurável**: Informe até 9 dígitos e gere apenas as posições faltantes
- ✅ **Alternância de formatação**: Retorna saída compacta (`11` chars) ou formatada (`14` chars)
- ✅ **Sobrescrita por chamada**: Os padrões da instância podem ser sobrescritos em uma única chamada de `generate()`
- ✅ **Validação tipada de opções**: Subclasses específicas de `TypeError`/`Exception` para uso inválido de opções
- ✅ **Duas formas de uso**: Orientada a objeto (`CpfGenerator`) e funcional (`cpf_gen()`)
- ✅ **Dependências mínimas**: Usa apenas os pacotes internos `lacus/br-utils-commons` e `lacus/cpf-dv`

## Instalação

```bash
# usando Composer
$ composer require lacus/cpf-gen
```

## Importação

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;

use function Lacus\BrUtils\Cpf\cpf_gen;
```

## Início rápido

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;

$generator = new CpfGenerator();

$generator->generate();                // ex.: "47844241055"
$generator->generate(format: true);    // ex.: "478.442.410-55"
```

## Utilização

Os principais recursos são a classe `CpfGenerator`, o objeto de opções `CpfGeneratorOptions` e o helper `cpf_gen()`.

### `CpfGenerator`

- **`__construct`**: `new CpfGenerator(?CpfGeneratorOptions $options = null, $format = null, $prefix = null)`

  Se `$options` for uma instância de `CpfGeneratorOptions`, essa mesma instância é armazenada internamente (mutações posteriores afetam futuras chamadas de `generate()` sem sobrescrita por chamada). Caso contrário, um novo objeto de opções é construído a partir dos valores nomeados.

- **`getOptions()`**: Retorna a instância interna de `CpfGeneratorOptions`.
- **`generate`**: `generate(?CpfGeneratorOptions $options = null, $format = null, $prefix = null): string`

  As opções por chamada são mescladas sobre os padrões da instância apenas naquela chamada. O valor retornado é:

  - `11` caracteres quando `format = false` (padrão)
  - `14` caracteres com separadores quando `format = true` (`000.000.000-00`)

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;

$generator = new CpfGenerator();

$generator->generate();                                  // ex.: "47844241055"
$generator->generate(format: true);                      // ex.: "478.442.410-55"
$generator->generate(prefix: '123456789');               // ex.: "12345678909"
$generator->generate(prefix: '123456789', format: true); // ex.: "123.456.789-09"
```

Opções padrão na instância; sobrescritas por chamada:

```php
$generator = new CpfGenerator(format: true);

$generator->generate();                // CPF formatado
$generator->generate(format: false);   // somente nesta chamada: sem formato
$generator->generate();                // volta ao padrão da instância
```

### `CpfGeneratorOptions`

`CpfGeneratorOptions` encapsula a configuração de geração (`format`, `prefix`), suporta acesso por propriedades mágicas (`__get`/`__set`) e permite mesclar valores em camadas via `overrides`.

- **Construtor**: `new CpfGeneratorOptions($format = null, $prefix = null, ?array $overrides = [])`
  - `overrides` aceita uma lista de arrays e/ou outras instâncias de `CpfGeneratorOptions`
  - a ordem de mesclagem é da esquerda para a direita (a última sobrescrita prevalece)
- **`set(...)`**: Atualiza um ou mais valores de opção e retorna `$this`
- **`getAll()`**: Retorna um snapshot superficial (`format`, `prefix`)

### Opções de geração

| Parâmetro | Tipo | Padrão | Descrição |
|-----------|------|--------|-----------|
| `format` | `?bool` | `false` | Se `true`, retorna CPF formatado (`000.000.000-00`); caso contrário, retorna saída compacta de 11 caracteres. Aplicam-se as regras de coerção booleana do PHP: a string não vazia `'false'` ativa a formatação; passe o booleano `false` para saída compacta |
| `prefix` | `?string` | `''` | Base inicial para geração. Remove primeiro os caracteres não numéricos e usa apenas os 9 primeiros dígitos sanitizados; dígitos sanitizados extras são ignorados |

Regras de validação do `prefix`:

- uma base de 9 dígitos todos zeros (`000000000`) é rejeitada
- 9 dígitos numéricos repetidos são rejeitados (ex.: `111111111`)

### Helper funcional

`cpf_gen()` é um atalho de conveniência:

- instancia um novo `CpfGenerator` com os mesmos argumentos do construtor
- chama `generate()` uma vez

```php
$cpf = cpf_gen();               // ex.: "47844241055"
$cpf = cpf_gen(format: true);   // ex.: "478.442.410-55"
$cpf = cpf_gen(prefix: '123456789');
```

### Erros e exceções

Este pacote usa a distinção **TypeError vs Exception**:

- **Erros de tipo** indicam tipo inválido na API/opções
- **Exceções** indicam valor inválido de opção ou violação de regra de negócio

Classes relevantes:

- `CpfGeneratorTypeError` (abstrata, estende `TypeError` do PHP)
- `CpfGeneratorOptionsTypeError`
- `CpfGeneratorException` (abstrata, estende `Exception`)
- `CpfGeneratorOptionPrefixInvalidException`

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionPrefixInvalidException;
use Lacus\BrUtils\Cpf\Exceptions\CpfGeneratorOptionsTypeError;

try {
    $generator = new CpfGenerator(prefix: '000000000');
    $generator->generate();
} catch (CpfGeneratorOptionPrefixInvalidException $e) {
    echo $e->getMessage();
}

try {
    new CpfGenerator(prefix: 123);
} catch (CpfGeneratorOptionsTypeError $e) {
    echo $e->getMessage();
}
```

## API

- **`CpfGenerator`**: Gera valores de CPF com opções padrão opcionais e sobrescritas por chamada
- **`CpfGeneratorOptions`**: Objeto de opções para `CpfGenerator`
- **`cpf_gen()`**: Atalho de conveniência para uso pontual
- **`CpfGeneratorOptions::CPF_LENGTH`**: `11`
- **`CpfGeneratorOptions::CPF_PREFIX_MAX_LENGTH`**: `9`
- **`CpfGeneratorOptions::DEFAULT_FORMAT`**: `false` — valor padrão de `format`
- **`CpfGeneratorOptions::DEFAULT_PREFIX`**: `''` — valor padrão de `prefix`
- **Exceções**: `CpfGeneratorTypeError`, `CpfGeneratorException`, `CpfGeneratorOptionsTypeError`, `CpfGeneratorOptionPrefixInvalidException`

## Contribuição e suporte

Contribuições são bem-vindas! Consulte as [Diretrizes de contribuição](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md). Se o projeto for útil para você, considere:

- ⭐ Dar uma estrela no repositório
- 🤝 Contribuir com código
- 💡 [Sugerir novas funcionalidades](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reportar bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## Licença

Este projeto está sob a licença MIT — veja o arquivo [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE).

## Changelog

Veja o [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/CHANGELOG.md) para alterações e histórico de versões.

---

Feito com ❤️ por [Lacus Solutions](https://github.com/LacusSolutions)
