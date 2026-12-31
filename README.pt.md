![cpf-val para PHP](https://br-utils.vercel.app/img/cover_cpf-val.jpg)

> 🌎 [Access documentation in English](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/README.md)

Utilitário em PHP para validar CPFs (Cadastro de Pessoa Física).

## Recursos

- ✅ **CPF de 11 dígitos**: Valida o CPF brasileiro padrão de 11 dígitos pelo algoritmo oficial de módulo 11
- ✅ **Entrada flexível**: Aceita `string` ou `list<string>`; elementos do array são concatenados na ordem
- ✅ **Agnóstico ao formato**: Remove todos os caracteres não numéricos antes de validar
- ✅ **Rejeição de dígitos repetidos**: CPFs com todos os dígitos iguais (ex.: `111.111.111-11`, `00000000000`) são rejeitados
- ✅ **Validação tipada de entrada**: Subclasse dedicada de `TypeError` para tipo de entrada inválido
- ✅ **Dependências mínimas**: [`lacus/cpf-dv`](https://packagist.org/packages/lacus/cpf-dv) para cálculo dos dígitos verificadores e [`lacus/br-utils-commons`](https://packagist.org/packages/lacus/br-utils-commons) para descrição de tipos nas mensagens de erro
- ✅ **Duas formas de uso**: Orientada a objeto (`CpfValidator`) e funcional (`cpf_val()`)

## Instalação

```bash
# usando Composer
$ composer require lacus/cpf-val
```

## Importação

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

use function Lacus\BrUtils\Cpf\cpf_val;
```

## Início rápido

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

$validator = new CpfValidator();

$validator->isValid('12345678909');      // true
$validator->isValid('123.456.789-09');   // true
$validator->isValid('12345678910');      // false (dígitos verificadores inválidos)
$validator->isValid('00000000000');      // false (dígitos repetidos)
```

Helper funcional:

```php
cpf_val('11144477735');      // true
cpf_val('111.444.777-35');   // true
cpf_val('11144477736');      // false
```

## Utilização

Os pontos principais são a classe `CpfValidator` e o helper `cpf_val()`.

### `CpfValidator`

- **`__construct`**: Não recebe argumentos. A validação de CPF não possui opções de configuração.
- **`isValid`**: `isValid(string|list<string> $cpfInput): bool`

  A entrada é normalizada para string (arrays de strings são concatenados). Em seguida, todos os caracteres não numéricos são removidos. Retorna `true` quando a entrada sanitizada tem exatamente **11** dígitos, a base não é uma sequência de dígitos todos iguais e os dígitos verificadores coincidem (`CpfCheckDigits` de **`lacus/cpf-dv`**). Caso contrário, retorna `false` sem lançar exceção.

  Se a entrada não for `string` nem `list` de strings, é lançada **`CpfValidatorInputTypeError`**.

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;

$validator = new CpfValidator();

$validator->isValid('123.456.789-09');             // true
$validator->isValid('12345678909');                // true
$validator->isValid(['123', '456', '789', '09']);  // true
$validator->isValid('12345678910');                // false (dígitos verificadores inválidos)
$validator->isValid('11111111111');                // false (dígitos repetidos)
```

### Helper funcional

`cpf_val()` executa a validação em uma instância compartilhada de `CpfValidator`. Use a função com um único argumento de entrada:

```php
cpf_val('11144477735');      // true
cpf_val('111.444.777-35');   // true
cpf_val('11144477736');      // false
cpf_val(['111', '444', '777', '35']);  // true
```

### Formatos de entrada

**String:** Apenas dígitos ou CPF já formatado (ex.: `123.456.789-09`, `499.784.420-90`, `011_258_960_00`). Caracteres não numéricos são removidos antes da validação; o resultado deve ter exatamente 11 dígitos.

**Array de strings:** Cada elemento deve ser string; os valores são concatenados (ex.: por dígito, segmentos agrupados ou misturados com pontuação). Elementos que não sejam string lançam **`CpfValidatorInputTypeError`**.

```php
<?php

use function Lacus\BrUtils\Cpf\cpf_val;

cpf_val(['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '9']);  // true
cpf_val(['123.456', '789-09']);  // true
```

### Regras de validação

- Caracteres não numéricos são removidos da entrada antes da validação.
- O CPF sanitizado deve ter exatamente 11 dígitos (`CpfValidator::CPF_LENGTH`).
- Bases com todos os dígitos iguais, como `00000000000` e `11111111111`, são rejeitadas.
- Ambos os dígitos verificadores são validados pelo algoritmo oficial de módulo 11.

CPF inválido (comprimento incorreto, dígitos repetidos ou dígitos verificadores que não coincidem) retorna **`false`**; falhas de validação não lançam exceção.

### Erros e exceções

Este pacote usa **TypeError** para tipos de entrada inválidos. Falhas de validação retornam `false`.

- **Tipo de entrada incorreto** (não `string` nem `list<string>`): **`CpfValidatorInputTypeError`** — estende **`CpfValidatorTypeError`** (estende `TypeError` do PHP).
- **`CpfValidatorException`**: base para erros de regra de negócio (não relacionados a tipo); atualmente sem subclasse concreta neste pacote.

```php
<?php

use Lacus\BrUtils\Cpf\CpfValidator;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorInputTypeError;
use Lacus\BrUtils\Cpf\Exceptions\CpfValidatorTypeError;

try {
    (new CpfValidator())->isValid(12345678909);
} catch (CpfValidatorInputTypeError $e) {
    echo $e->getMessage();
}

try {
    (new CpfValidator())->isValid(null);
} catch (CpfValidatorTypeError $e) {
    echo $e->getMessage();
}
```

### Outros recursos disponíveis

- **`CpfValidator::CPF_LENGTH`**: `11` — comprimento padrão do CPF após sanitização, exposto como constante de classe.

## API

- **`CpfValidator`**: Classe para validar CPF (sem opções); aceita `string|list<string>` em `isValid()`.
- **`cpf_val()`**: Helper de conveniência para uso pontual.
- **`CpfValidator::CPF_LENGTH`**: `11` — comprimento padrão do CPF após sanitização.
- **Exceções**: `CpfValidatorTypeError`, `CpfValidatorInputTypeError`, `CpfValidatorException`.

## Contribuição e suporte

Contribuições são bem-vindas! Consulte as [Diretrizes de contribuição](https://github.com/LacusSolutions/br-utils-php/blob/main/CONTRIBUTING.md). Se o projeto for útil para você, considere:

- ⭐ Dar uma estrela no repositório
- 🤝 Contribuir com código
- 💡 [Sugerir novas funcionalidades](https://github.com/LacusSolutions/br-utils-php/issues)
- 🐛 [Reportar bugs](https://github.com/LacusSolutions/br-utils-php/issues)

## Licença

Este projeto está sob a licença MIT — veja o arquivo [LICENSE](https://github.com/LacusSolutions/br-utils-php/blob/main/LICENSE).

## Changelog

Veja o [CHANGELOG](https://github.com/LacusSolutions/br-utils-php/blob/main/packages/cpf-val/CHANGELOG.md) para alterações e histórico de versões.

---

Feito com ❤️ por [Lacus Solutions](https://github.com/LacusSolutions)
