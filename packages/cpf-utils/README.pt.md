![cpf-utils para PHP](https://br-utils.vercel.app/img/cover_cpf-utils.jpg)

> 🌎 [Access documentation in English](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-utils/README.md)

Utilitário em PHP para formatar, gerar e validar CPF (Cadastro de Pessoas Físicas). Oferece uma classe wrapper para [`lacus/cpf-fmt`](https://packagist.org/packages/lacus/cpf-fmt), [`lacus/cpf-gen`](https://packagist.org/packages/lacus/cpf-gen) e [`lacus/cpf-val`](https://packagist.org/packages/lacus/cpf-val), além dos recursos fornecidos por esses pacotes.

## Recursos

- ✅ **API unificada**: Uma classe `CpfUtils` para formatação, geração e validação
- ✅ **Componentes empacotados**: Todas as classes de formatador, gerador e validador, objetos de opções e helpers dos pacotes relacionados estão disponíveis em `Lacus\BrUtils\Cpf\`
- ✅ **CPF numérico**: Suporte completo ao CPF numérico padrão de 11 dígitos
- ✅ **Entrada flexível**: `format()` e `isValid()` aceitam `string` ou `list<string>`
- ✅ **Padrões configuráveis**: Defina opções de formatador e gerador na instância
- ✅ **Sobrescrita por chamada**: Sobrescreva qualquer opção de componente em uma única chamada de método
- ✅ **Duas formas de uso**: Fachada unificada (`CpfUtils`) ou componentes isolados (`CpfFormatter`, `CpfGenerator`, `CpfValidator`) e helpers funcionais (`cpf_fmt()`, `cpf_gen()`, `cpf_val()`)
- ✅ **Tratamento de erros tipado**: Hierarquias dedicadas de `TypeError` / `Exception` dos pacotes empacotados

## Instalação

```bash
# usando Composer
$ composer require lacus/cpf-utils
```

Isso instala **`lacus/cpf-utils`** junto com [`lacus/cpf-fmt`](https://packagist.org/packages/lacus/cpf-fmt), [`lacus/cpf-gen`](https://packagist.org/packages/lacus/cpf-gen) e [`lacus/cpf-val`](https://packagist.org/packages/lacus/cpf-val). Não é necessário executar `composer require` separado para os pacotes de componentes ao usar **`lacus/cpf-utils`**.

## Importação

Escolha a API que melhor se adapta ao seu caso. Todos os símbolos abaixo compartilham o namespace **`Lacus\BrUtils\Cpf\`** e ficam disponíveis após instalar **`lacus/cpf-utils`**.

**Fachada unificada:**

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;
```

**Componentes isolados (orientados a objeto):**

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfGeneratorOptions;
use Lacus\BrUtils\Cpf\CpfValidator;
```

**Helpers funcionais** (autoload dos pacotes de componentes empacotados):

```php
<?php

use function Lacus\BrUtils\Cpf\cpf_fmt;
use function Lacus\BrUtils\Cpf\cpf_gen;
use function Lacus\BrUtils\Cpf\cpf_val;
```

## Início rápido

**Com `CpfUtils` (tudo em um):**

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;

$utils = new CpfUtils();
$cpf = '11144477735';

$utils->format($cpf);    // '111.444.777-35'
$utils->isValid($cpf);   // true
$utils->generate();      // ex.: '47844241055'
```

**Com componentes isolados:**

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfGenerator;
use Lacus\BrUtils\Cpf\CpfValidator;

$cpf = '11144477735';

(new CpfFormatter())->format($cpf);   // '111.444.777-35'
(new CpfValidator())->isValid($cpf);  // true
(new CpfGenerator())->generate();     // ex.: '47844241055'
```

**Com helpers funcionais:**

```php
<?php

use function Lacus\BrUtils\Cpf\cpf_fmt;
use function Lacus\BrUtils\Cpf\cpf_gen;
use function Lacus\BrUtils\Cpf\cpf_val;

$cpf = '11144477735';

cpf_fmt($cpf);   // '111.444.777-35'
cpf_val($cpf);   // true
cpf_gen();       // ex.: '47844241055'
```

## Utilização

Há três formas equivalentes de uso:

1. **`CpfUtils`**: instância única com padrões compartilhados entre formatar, gerar e validar.
2. **Classes de componente**: `CpfFormatter`, `CpfGenerator` e `CpfValidator` diretamente (as mesmas classes usadas internamente por `CpfUtils`).
3. **Helpers funcionais**: `cpf_fmt()`, `cpf_gen()` e `cpf_val()` para chamadas pontuais sem gerenciar instâncias.

As três abordagens expõem as mesmas opções e o mesmo comportamento. Para tabelas completas de opções e detalhes específicos de cada componente, consulte o README de cada [pacote empacotado](#pacotes-empacotados).

### `CpfUtils`

- **`__construct`**: `new CpfUtils($formatter = [], $generator = [])`

  Cada argumento pode ser um array de opções (espalhado no construtor do `*Options` do componente), uma instância de `CpfFormatterOptions` / `CpfGeneratorOptions` (armazenada por referência, então alterá-la depois afeta chamadas seguintes sem sobrescrita por chamada) ou omitido para usar os padrões. A validação não tem opções configuráveis em CPF, então o validador interno sempre usa os padrões.

  Exemplo: `new CpfUtils(formatter: ['hidden' => true], generator: ['format' => true])`.

- **`format`**: `format(string|list<string> $cpfInput, ?CpfFormatterOptions $options = null, …opções do formatador como parâmetros nomeados…): string`

  Delega para `CpfFormatter::format()`. Opções por chamada são mescladas sobre os padrões da instância apenas naquela chamada. O argumento `$options` pode ser uma instância de `CpfFormatterOptions` ou um array associativo, e tem precedência sobre parâmetros nomeados quando ambos são informados.

- **`generate`**: `generate(?CpfGeneratorOptions $options = null, $format = null, $prefix = null): string`

  Delega para `CpfGenerator::generate()`. Opções por chamada são mescladas sobre os padrões da instância apenas naquela chamada.

- **`isValid`**: `isValid(string|list<string> $cpfInput): bool`

  Delega para `CpfValidator::isValid()`. A validação de CPF não tem opções.

- **`getFormatter()`**, **`getGenerator()`**, **`getValidator()`**: Retornam as instâncias internas dos componentes para uso direto.

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;

$utils = new CpfUtils();

$utils->format('11144477735');                           // '111.444.777-35'
$utils->format('11144477735', hidden: true);             // '111.***.***-**'
$utils->isValid('111.444.777-35');                       // true
$utils->isValid('111.444.777-36');                       // false
$utils->generate(format: true);                          // ex.: '478.442.410-55'
$utils->generate(prefix: '123456789');                   // '12345678909'
```

### Padrões da instância e sobrescritas por chamada

```php
$utils = new CpfUtils(
    formatter: ['hidden' => true, 'hiddenKey' => '#'],
    generator: ['format' => true],
);

$cpf = '11144477735';

$utils->format($cpf);                 // mascarado (padrões do formatador da instância)
$utils->format($cpf, hidden: false);  // apenas nesta chamada: sem máscara
$utils->generate(format: false);      // apenas nesta chamada: saída compacta
```

### Formatação (`format`)

Suporta as mesmas opções de [`lacus/cpf-fmt`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.md). Passe-as ao construtor de `CpfUtils` (argumento `formatter`), por chamada de `format()`, ou via `CpfFormatter` / `cpf_fmt()`.

| Parâmetro | Tipo | Padrão | Descrição |
|-----------|------|--------|-----------|
| `hidden` | `?bool` | `false` | Quando `true`, substitui o intervalo inclusivo de índices `[hiddenStart, hiddenEnd]` na string normalizada de 11 dígitos antes de aplicar a pontuação |
| `hiddenKey` | `?string` | `'*'` | Substituição para cada posição oculta (pode ter vários caracteres ou ser vazia); não pode usar caracteres de chave proibidos |
| `hiddenStart` | `?int` | `3` | Índice inicial `0`–`10` (inclusivo) |
| `hiddenEnd` | `?int` | `10` | Índice final `0`–`10` (inclusivo); se `hiddenStart > hiddenEnd`, os valores são trocados |
| `dotKey` | `?string` | `'.'` | Separador entre os grupos `XXX` / `XXX` / `XXX` |
| `dashKey` | `?string` | `'-'` | Separador antes dos dois últimos dígitos |
| `escape` | `?bool` | `false` | Quando `true`, escapa a string final para HTML (`HtmlUtils::escape`) |
| `encode` | `?bool` | `false` | Quando `true`, codifica a string final para URL (`UrlUtils::encodeUriComponent`) |
| `onFail` | `?\Closure` | veja abaixo | `Closure(mixed $value, CpfFormatterException $e): string` usada quando o tamanho sanitizado ≠ 11 |

O **`onFail`** padrão retorna uma string vazia. A exceção passada em falhas de tamanho é **`CpfFormatterInputLengthException`**. Tamanho inválido **não** lança exceção em `format()`; tipos de entrada inválidos lançam **`CpfFormatterInputTypeError`**.

```php
$cpf = '11144477735';

$utils->format($cpf);                                            // '111.444.777-35'
$utils->format($cpf, hidden: true, hiddenKey: '#');              // '111.###.###-##'
$utils->format($cpf, dotKey: '', dashKey: '_');                  // '111444777_35'
$utils->format($cpf, dotKey: ' ', encode: true);                 // '111%20444%20777-35'
```

### Geração (`generate`)

Suporta as mesmas opções de [`lacus/cpf-gen`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.md). Passe-as ao construtor de `CpfUtils` (argumento `generator`), por chamada de `generate()`, ou via `CpfGenerator` / `cpf_gen()`.

| Parâmetro | Tipo | Padrão | Descrição |
|-----------|------|--------|-----------|
| `format` | `?bool` | `false` | Quando `true`, retorna o CPF formatado (`000.000.000-00`); caso contrário, retorna a saída compacta de 11 caracteres. A coerção booleana do PHP se aplica: a string não vazia `'false'` ativa a formatação; passe o booleano `false` para saída compacta |
| `prefix` | `?string` | `''` | Semente base para a geração. Caracteres não numéricos são removidos primeiro, depois apenas os 9 primeiros dígitos sanitizados são usados; dígitos sanitizados extras são ignorados |

Regras de validação de `prefix`:

- a base de 9 dígitos todos zeros (`000000000`) é rejeitada
- 9 dígitos numéricos repetidos são rejeitados (ex.: `111111111`)

```php
$utils->generate();                                  // ex.: '47844241055'
$utils->generate(format: true);                      // ex.: '478.442.410-55'
$utils->generate(prefix: '123456789');               // '12345678909'
$utils->generate(prefix: '123456789', format: true); // '123.456.789-09'
```

### Validação (`isValid`)

Suporta o mesmo comportamento de [`lacus/cpf-val`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.md). A validação de CPF não tem opções configuráveis; passe a entrada para `isValid()` ou use `CpfValidator` / `cpf_val()`.

A validação remove caracteres não numéricos, exige exatamente 11 dígitos, rejeita sequências de dígitos repetidos (ex.: `11111111111`) e verifica os dois dígitos verificadores pelo `lacus/cpf-dv`. Dados de CPF inválidos retornam `false` sem lançar exceção. Tipos de entrada inválidos lançam `CpfValidatorInputTypeError`.

```php
$utils = new CpfUtils();

$utils->isValid('11144477735');                // true
$utils->isValid('111.444.777-35');             // true
$utils->isValid(['111', '444', '777', '35']);  // true
$utils->isValid('11144477736');                // false (dígitos verificadores inválidos)
$utils->isValid('11111111111');                // false (dígitos repetidos)
$utils->isValid('123');                        // false (tamanho inválido)
```

### Componentes empacotados (isolados)

Instale **`lacus/cpf-utils`** uma vez; importe e use qualquer recurso dos pacotes relacionados sem precisar instalá-los separadamente.

#### `CpfFormatter` e `cpf_fmt()`

Mesma API de [`lacus/cpf-fmt`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.md).

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;

use function Lacus\BrUtils\Cpf\cpf_fmt;

$cpf = '11144477735';

$formatter = new CpfFormatter(hidden: true);
$formatter->format($cpf);                     // mascarado com os padrões da instância
$formatter->format($cpf, hidden: false);      // sobrescrita por chamada

cpf_fmt($cpf);                                // '111.444.777-35'
cpf_fmt($cpf, hidden: true, hiddenKey: '#');  // '111.###.###-##'
```

#### `CpfGenerator` e `cpf_gen()`

Mesma API de [`lacus/cpf-gen`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.md).

```php
<?php

use Lacus\BrUtils\Cpf\CpfGenerator;

use function Lacus\BrUtils\Cpf\cpf_gen;

$generator = new CpfGenerator(format: true);

$generator->generate();                       // CPF formatado
$generator->generate(format: false);          // por chamada: saída compacta

cpf_gen();                                    // ex.: '47844241055'
cpf_gen(format: true);                        // ex.: '478.442.410-55'
cpf_gen(prefix: '123456789');                 // '12345678909'
```

#### `CpfValidator` e `cpf_val()`

Mesma API de [`lacus/cpf-val`](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.md).

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

use function Lacus\BrUtils\Cpf\cpf_val;

$validator = new CpfValidator();

$validator->isValid('111.444.777-35');        // true
$validator->isValid('11144477736');           // false

cpf_val('11144477735');                       // true
cpf_val('11144477736');                       // false
```

#### Combinando formas de uso

Use `CpfUtils` onde uma configuração compartilhada ajuda, e componentes isolados em outros lugares. São as mesmas classes subjacentes:

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfUtils;

use function Lacus\BrUtils\Cpf\cpf_val;

$utils = new CpfUtils(formatter: ['hidden' => true]);

// Pela fachada
$utils->format('11144477735');

// Pelo componente retornado pela fachada (mesma instância do formatador)
$utils->getFormatter()->format('11144477735', hidden: false);

// Por uma instância separada do componente
(new CpfFormatter())->format('11144477735');

// Pelo helper funcional
cpf_val('111.444.777-35');
```

### Acessando componentes a partir de `CpfUtils`

```php
$utils = new CpfUtils();

$formatter = $utils->getFormatter();
$generator = $utils->getGenerator();
$validator = $utils->getValidator();

$formatter->format('11144477735', hidden: true);
$generator->generate(format: true);
$validator->isValid('11144477735');
```

Use **`getFormatter()`**, **`getGenerator()`** e **`getValidator()`** quando já tiver uma instância de `CpfUtils` e quiser o componente configurado sem criar outro. As instâncias retornadas compartilham as mesmas opções passadas ao construtor de `CpfUtils`.

### Erros e exceções

`CpfUtils` não define tipos de exceção próprios; propaga erros dos pacotes empacotados:

- **Formatação**: `CpfFormatterInputTypeError`, `CpfFormatterOptionsTypeError`, `CpfFormatterOptionsHiddenRangeInvalidException`, `CpfFormatterOptionsForbiddenKeyCharacterException` e classes relacionadas.
- **Geração**: `CpfGeneratorOptionsTypeError`, `CpfGeneratorOptionPrefixInvalidException` e classes relacionadas.
- **Validação**: `CpfValidatorInputTypeError` e classes relacionadas.

Tipos de opção inválidos são subclasses de **`TypeError`**; valores de opção inválidos são subclasses de **`Exception`**. Falha de validação retorna `false`; falha de tamanho na formatação é tratada por **`onFail`**.

```php
<?php

use Lacus\BrUtils\Cpf\CpfUtils;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;

try {
    (new CpfUtils())->format(12345);
} catch (CpfFormatterInputTypeError $e) {
    echo $e->getMessage();
}

try {
    (new CpfUtils())->isValid(11144477735);
} catch (CpfValidatorInputTypeError $e) {
    echo $e->getMessage();
}
```

### Pacotes empacotados

| Pacote | Principais recursos | README |
|--------|---------------------|--------|
| [`lacus/cpf-fmt`](https://packagist.org/packages/lacus/cpf-fmt) | `CpfFormatter`, `CpfFormatterOptions`, `cpf_fmt()` | [documentação](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.pt.md) |
| [`lacus/cpf-gen`](https://packagist.org/packages/lacus/cpf-gen) | `CpfGenerator`, `CpfGeneratorOptions`, `cpf_gen()` | [documentação](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-gen/README.pt.md) |
| [`lacus/cpf-val`](https://packagist.org/packages/lacus/cpf-val) | `CpfValidator`, `cpf_val()` | [documentação](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.pt.md) |

Todos os itens acima são trazidos como dependências de **`lacus/cpf-utils`** e compartilham o namespace **`Lacus\BrUtils\Cpf\`**. Para tabelas completas de opções, listas de exceções e comportamentos de borda, consulte o README de cada pacote.

## API

- **`CpfUtils`**: Classe de fachada unificada para formatação, geração e validação de CPF. O construtor aceita opções de formatador e gerador (arrays ou objetos de opções); métodos: `format()`, `generate()`, `isValid()`, `getFormatter()`, `getGenerator()`, `getValidator()`.
- **`CpfFormatter`**, **`CpfFormatterOptions`**, **`cpf_fmt()`**: Recursos de formatação do pacote `lacus/cpf-fmt` empacotado.
- **`CpfGenerator`**, **`CpfGeneratorOptions`**, **`cpf_gen()`**: Recursos de geração do pacote `lacus/cpf-gen` empacotado.
- **`CpfValidator`**, **`cpf_val()`**: Recursos de validação do pacote `lacus/cpf-val` empacotado.
- **Exceções**:
  - `CpfFormatterTypeError` (estende `TypeError`): `CpfFormatterInputTypeError`, `CpfFormatterOptionsTypeError`.
  - `CpfFormatterException` (estende `Exception`): `CpfFormatterInputLengthException`, `CpfFormatterOptionsHiddenRangeInvalidException`, `CpfFormatterOptionsForbiddenKeyCharacterException`.
  - `CpfGeneratorTypeError` (estende `TypeError`): `CpfGeneratorOptionsTypeError`.
  - `CpfGeneratorException` (estende `Exception`): `CpfGeneratorOptionPrefixInvalidException`.
  - `CpfValidatorTypeError` (estende `TypeError`): `CpfValidatorInputTypeError`.
  - `CpfValidatorException` (estende `Exception`).

## Contribuição e suporte

Contribuições são bem-vindas! Consulte nossas [Diretrizes de Contribuição](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md) para detalhes. Se este projeto for útil para você, considere:

- ⭐ Dar uma estrela no repositório
- 🤝 Contribuir com o código
- 💡 [Sugerir novos recursos](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Relatar bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## Licença

Este projeto está licenciado sob a Licença MIT — consulte o arquivo [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE) para detalhes.

## Changelog

Consulte o [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-utils/CHANGELOG.md) para uma lista de alterações e histórico de versões.

---

Feito com ❤️ por [Lacus Solutions](https://github.com/LacusSolutions)
