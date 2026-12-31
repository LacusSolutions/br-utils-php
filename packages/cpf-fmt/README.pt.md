![cpf-fmt para PHP](https://br-utils.vercel.app/img/cover_cpf-fmt.jpg)

> 🌎 [Access documentation in English](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/README.md)

Utilitário em PHP para formatar CPF (Cadastro de Pessoas Físicas) como valor numérico de 11 dígitos, com opções de máscara, escape HTML e codificação para URL.

## Recursos

- ✅ **CPF numérico**: Formata números de CPF de 11 dígitos, incluindo zeros à esquerda
- ✅ **Entrada flexível**: Aceita `string` ou `list<string>`; elementos do array são concatenados na ordem
- ✅ **Agnóstico ao formato**: Remove caracteres não numéricos da entrada em string
- ✅ **Delimitadores personalizáveis**: `dotKey` e `dashKey` podem ser vazios ou strings de um ou vários caracteres
- ✅ **Mascaramento**: Ocultação opcional de um intervalo de índices com string de substituição configurável (`hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`)
- ✅ **Saída HTML e URL**: `escape` opcional (entidades HTML) e `encode` opcional (codificação tipo componente de URI, semelhante ao `encodeURIComponent` do JavaScript)
- ✅ **Erro de tamanho sem exceção**: Comprimento inválido após sanitização é tratado via `onFail` (o padrão retorna string vazia)
- ✅ **Dependências mínimas**: Apenas [`lacus/br-utils-commons`](https://packagist.org/packages/lacus/br-utils-commons)
- ✅ **Tratamento de erros**: Erros de tipo para uso incorreto da API; validação de opções com exceções específicas

## Instalação

```bash
# usando Composer
$ composer require lacus/cpf-fmt
```

## Importação

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\CpfFormatterOptions;

use function Lacus\BrUtils\Cpf\cpf_fmt;
```

O arquivo autoload `cpf-fmt.php` também define a constante global `Lacus\BrUtils\Cpf\CPF_LENGTH` (`11`), alinhada a `CpfFormatterOptions::CPF_LENGTH`.

## Início rápido

```php
<?php

use Lacus\BrUtils\Cpf\CpfFormatter;

$formatter = new CpfFormatter();

$formatter->format('12345678910');   // '123.456.789-10'
$formatter->format('03603568195');   // '036.035.681-95'
```

## Utilização

Os pontos principais são a classe `CpfFormatter`, o objeto de valor `CpfFormatterOptions` e o helper `cpf_fmt()`.

### `CpfFormatter`

- **`__construct`**: Opções padrão de formatação. O primeiro parâmetro pode ser `null` ou uma instância de `CpfFormatterOptions` (essa instância é armazenada; alterações posteriores afetam chamadas a `format` que não passarem opções por chamada). Também é possível passar campos como argumentos nomeados (`hidden`, `hiddenKey`, `dotKey`, …). Se o primeiro argumento não for uma instância de `CpfFormatterOptions`, é criado um novo `CpfFormatterOptions` a partir desses valores nomeados. Exemplo: `new CpfFormatter(hidden: true, dotKey: '_')`.
- **`getOptions()`**: Retorna o `CpfFormatterOptions` da instância (o mesmo objeto usado internamente).
- **`format`**: `format(string|list<string> $cpfInput, ?CpfFormatterOptions|array $options, …opções nomeadas…): string`

  A entrada é normalizada removendo caracteres não numéricos. Se o comprimento após sanitização não for exatamente **11**, o callback **`onFail`** é chamado com a entrada original e uma `CpfFormatterInputLengthException`; o valor de retorno do callback é o resultado (nada é lançado por comprimento).

  Se a entrada não for `string` nem `list` de strings, é lançada **`CpfFormatterInputTypeError`**.

  As opções por chamada são mescladas sobre os padrões da instância apenas naquela chamada (os padrões da instância não mudam). É possível passar uma instância de `CpfFormatterOptions` ou um array associativo como segundo argumento, além de parâmetros nomeados; o argumento `options` prevalece sobre parâmetros nomeados quando ambos são informados.

### `CpfFormatterOptions`

Armazena todas as configurações do formatador. Construa com parâmetros nomeados e `overrides` opcional (lista de arrays e/ou outras instâncias de `CpfFormatterOptions`, mescladas em ordem). Expõe propriedades via `__get` / `__set` mágicos (`hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`, `dotKey`, `dashKey`, `escape`, `encode`, `onFail`).

- **`getAll()`**: Retorna um array superficial com todas as opções.
- **`set(...)`**: Atualiza vários campos de uma vez; retorna `$this`.
- **`setHiddenRange(?int $hiddenStart, ?int $hiddenEnd)`**: Valida índices em **`[0, 10]`** (inclusivos); se `hiddenStart > hiddenEnd`, os valores são trocados. Argumentos `null` usam os padrões (`DEFAULT_HIDDEN_START` / `DEFAULT_HIDDEN_END`).
- **`getDefaultOnFail()`**: Retorna o closure padrão de `onFail` do pacote (retorna `''` para comprimento inválido).

**`hiddenStart` / `hiddenEnd`**: Os índices referem-se à **string CPF normalizada de 11 dígitos** (antes de inserir pontuação). O intervalo inclusivo é substituído internamente por placeholders e depois por `hiddenKey` (permite chaves com vários caracteres ou string vazia).

**Opções de chave** (`hiddenKey`, `dotKey`, `dashKey`): Devem ser strings e não podem conter caracteres em `CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS` (reservados para a lógica interna).

### Helper funcional

`cpf_fmt()` instancia um novo `CpfFormatter` com os mesmos parâmetros do construtor (a partir das opções opcionais / argumentos nomeados) e chama `format($cpfInput)` uma vez. Use argumentos nomeados para as opções: por exemplo `cpf_fmt($cpf, hidden: true)` ou `cpf_fmt($cpf, dotKey: '')`.

```php
$cpf = '12345678910';

cpf_fmt($cpf);                 // '123.456.789-10'
cpf_fmt($cpf, hidden: true);   // '123.***.***-**'
cpf_fmt(                       // '123456789_10'
  $cpf,
  dotKey: '',
  dashKey: '_',
);
```

### Exemplos orientados a objeto

```php
$formatter = new CpfFormatter();
$cpf = '12345678910';

$formatter->format($cpf);   // '123.456.789-10'
$formatter->format(         // '123.###.###-##'
    $cpf,
    hidden: true,
    hiddenKey: '#',
    hiddenStart: 3,
    hiddenEnd: 10,
);
```

Opções padrão na instância; sobrescritas por chamada:

```php
$formatter = new CpfFormatter(hidden: true);

$formatter->format($cpf);                  // usa mascaramento da instância
$formatter->format($cpf, hidden: false);   // só esta chamada: sem máscara
$formatter->format($cpf);                  // volta aos padrões da instância
```

### Formatos de entrada

**String:** dígitos crus ou CPF já formatado (ex.: `123.456.789-10`, `809 765 110 61`). Caracteres não numéricos são removidos.

**Array de strings:** cada elemento deve ser string; os valores são concatenados (por dígito, grupos ou misturados com pontuação — tudo é removido na normalização). Elementos que não são strings não são permitidos.

### Opções de formatação

| Parâmetro | Tipo | Padrão | Descrição |
|-----------|------|--------|-----------|
| `hidden` | `?bool` | `false` | Se `true`, substitui o intervalo inclusivo `[hiddenStart, hiddenEnd]` na string normalizada de 11 dígitos antes de aplicar a pontuação |
| `hiddenKey` | `?string` | `'*'` | Substituição para cada posição oculta (pode ser multi-caractere ou vazia); não pode usar caracteres de chave proibidos |
| `hiddenStart` | `?int` | `3` | Índice inicial `0`–`10` (inclusivo) |
| `hiddenEnd` | `?int` | `10` | Índice final `0`–`10` (inclusivo); se `hiddenStart > hiddenEnd`, são trocados |
| `dotKey` | `?string` | `'.'` | Separador entre os grupos `XXX` / `XXX` / `XXX` |
| `dashKey` | `?string` | `'-'` | Separador antes dos dois últimos dígitos |
| `escape` | `?bool` | `false` | Se `true`, aplica escape HTML na string final (`HtmlUtils::escape`) |
| `encode` | `?bool` | `false` | Se `true`, codifica a string final para URL (`UrlUtils::encodeUriComponent`) |
| `onFail` | `?\Closure` | ver abaixo | `Closure(mixed $value, CpfFormatterException $e): string` — usado quando o comprimento sanitizado ≠ 11 |

O **`onFail`** padrão retorna string vazia. A exceção passada em falhas de comprimento é **`CpfFormatterInputLengthException`** (`actualInput`, `evaluatedInput`, `expectedLength`).

### Erros e exceções

- **Tipo de entrada incorreto** (não é `string` nem `list<string>`): **`CpfFormatterInputTypeError`** — estende **`CpfFormatterTypeError`** (estende `TypeError` do PHP).
- **Tipos ou valores de opção inválidos ao construir ou mesclar opções**: **`CpfFormatterOptionsTypeError`**, **`CpfFormatterOptionsHiddenRangeInvalidException`**, **`CpfFormatterOptionsForbiddenKeyCharacterException`** — estendem **`CpfFormatterTypeError`** ou **`CpfFormatterException`** conforme o caso.

Incompatibilidade de comprimento **não** é lançada por `format()`; trate em **`onFail`**.

```php
use Lacus\BrUtils\Cpf\CpfFormatter;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputLengthException;
use Lacus\BrUtils\Cpf\Exceptions\CpfFormatterInputTypeError;

try {
    (new CpfFormatter())->format(12345);
} catch (CpfFormatterInputTypeError $e) {
    // entrada deve ser string ou string[]
}

$out = (new CpfFormatter())->format(
    'short',
    onFail: static fn ($value, CpfFormatterInputLengthException $e) => 'invalid'
);
```

### Outros recursos disponíveis

- **`CPF_LENGTH`**: `11` — `CpfFormatterOptions::CPF_LENGTH`, e constante global `Lacus\BrUtils\Cpf\CPF_LENGTH` quando `cpf-fmt.php` é carregado pelo autoload do Composer.
- **`CpfFormatterOptions::DISALLOWED_KEY_CHARACTERS`**: Caracteres proibidos em `hiddenKey`, `dotKey`, `dashKey`.
- **`CpfFormatterOptions::getDefaultOnFail()`**: Callback padrão de falha compartilhado.

## API

- **`CpfFormatter`**: Classe principal do formatador. Aceita opções padrão no construtor, expõe `getOptions()` e formata a entrada via `format()`.
- **`CpfFormatterOptions`**: Objeto de valor com as opções de `CpfFormatter` (`hidden`, `hiddenKey`, `hiddenStart`, `hiddenEnd`, `dotKey`, `dashKey`, `escape`, `encode`, `onFail`). Métodos: `getAll()`, `set()`, `setHiddenRange()`, `getDefaultOnFail()`; constantes: `CPF_LENGTH`, `DEFAULT_*`, `DISALLOWED_KEY_CHARACTERS`.
- **`cpf_fmt()`**: Helper de uso único que cria um `CpfFormatter` e chama `format()`.
- **`CPF_LENGTH`**: `11` — quantidade de dígitos do CPF (`CpfFormatterOptions::CPF_LENGTH` e constante de namespace em `cpf-fmt.php`).
- **Exceções**:
  - `CpfFormatterTypeError` (estende `TypeError`): `CpfFormatterInputTypeError`, `CpfFormatterOptionsTypeError`.
  - `CpfFormatterException` (estende `Exception`): `CpfFormatterInputLengthException`, `CpfFormatterOptionsHiddenRangeInvalidException`, `CpfFormatterOptionsForbiddenKeyCharacterException`.

## Contribuição e suporte

Contribuições são bem-vindas! Consulte as [Diretrizes de contribuição](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md). Se o projeto for útil para você, considere:

- ⭐ Dar uma estrela no repositório
- 🤝 Contribuir com código
- 💡 [Sugerir novas funcionalidades](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reportar bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## Licença

Este projeto está sob a licença MIT — veja o arquivo [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE).

## Changelog

Veja o [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-fmt/CHANGELOG.md) para alterações e histórico de versões.

---

Feito com ❤️ por [Lacus Solutions](https://github.com/LacusSolutions)
