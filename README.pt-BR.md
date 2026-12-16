# GouveaTech Multitenant

Biblioteca PHP independente de framework para resolver tenants, gerenciar contexto e aplicar limites explícitos em SaaS multiempresa, sem dependências externas de runtime.

- PHP 8.1–8.5, Composer 2 e PSR-4
- IDs e identidades imutáveis com tipo explícito
- Resolução por ID, domínio, subdomínio, segmento de URL e cabeçalho allowlistado
- Resolução composta falha diante de tenant ausente, inativo, rejeitado ou conflitante
- Escopos aninhados com limpeza em `finally` e pilha independente por Fiber
- Verificação de pertencimento, parâmetros SQL vinculados e namespaces lógicos
- Interfaces para registro de tenants, schemas e conexões

## Instalação

```sh
composer require gouveatech/multitenant
```

## Resolver e ativar um tenant

```php
<?php

use GouveaTech\Multitenant\DomainTenantResolver;
use GouveaTech\Multitenant\InMemoryTenantRegistry;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantResolutionInput;
use GouveaTech\Multitenant\TenantScope;

$tenantId = TenantId::fromText('acme');
$registry = new InMemoryTenantRegistry(
    [new Tenant($tenantId)],
    [['domain' => 'acme.example.test', 'tenantId' => $tenantId]],
);
$tenant = (new DomainTenantResolver($registry))
    ->resolve(new TenantResolutionInput(host: 'ACME.EXAMPLE.TEST:443'))
    ->requireTenant();
$context = new TenantContext($tenant);

(new TenantScope())->run($context, static function (TenantContext $active): void {
    // Passe $active explicitamente aos serviços e adaptadores de persistência.
    echo $active->tenantId()->value();
});
```

`TenantId::fromInteger(42)` e `TenantId::fromText('42')` são identidades diferentes. Texto numérico não é convertido implicitamente. Entradas desconhecidas, inativas, inválidas e ambíguas geram exceções específicas quando `requireTenant()` é chamado.

Origens HTTP textuais usam `TenantIdInputMode::TEXT` por padrão. Configure explicitamente `TenantIdInputMode::NUMERIC` para subdomínio, segmento de URL ou cabeçalho autorizado apenas quando o contrato dessa origem definir o valor como ID inteiro. O resolver de ID explícito recebe um `TenantId` já tipado em `TenantResolutionInput`.

## Resolução e confiança

Cada resolver recebe um `TenantResolutionInput` fornecido pela aplicação. A biblioteca nunca lê superglobais. Um resolver composto avalia todas as estratégias aplicáveis: identidades diferentes são ambíguas e uma origem fornecida mas inválida não cai silenciosamente para outra origem.

`AllowlistedTenantHeaderPolicy` verifica se o nome do cabeçalho foi configurado; não comprova sua origem de rede. Use cabeçalhos apenas quando a infraestrutura confiável remover versões enviadas pelo cliente e inserir o valor autorizado. Host e caminho também devem vir do limite de roteamento esperado pela aplicação.

Resolver o tenant identifica uma unidade ativa, mas **não** autentica o usuário nem autoriza uma operação.

## Ciclo de vida e Fibers

`TenantScope::run()` ativa o contexto e restaura o escopo anterior em `finally`, inclusive quando o callback lança uma exceção. Cada Fiber tem sua própria pilha. Um Fiber filho não herda o contexto do criador: passe o `TenantContext` explicitamente e chame `run()` dentro dele. Processos PHP separados têm memórias separadas; jobs sequenciais não retêm estado ambiente após o retorno de `run()`.

O contexto é uma fotografia imutável de identidade, não uma credencial. `toArray()` inclui apenas um ID versionado. `fromArray()` consulta o registro atual e recusa tenants ausentes ou inativos. O payload de fila não é assinado; o worker deve autenticar e autorizar o job separadamente.

## Persistência e limites de recursos

`TenantSqlScope` aceita apenas as colunas fixas `tenant_id` e `company_id` e separa o predicado do valor vinculado. Não concatene dados externos em SQL. O helper não envolve consultas arbitrárias nem aplica escopo automaticamente a escrita: todo caminho de leitura e escrita deve usar o adaptador da aplicação.

Se IDs inteiros e textuais com os mesmos dígitos puderem coexistir, o schema e o adaptador devem preservar essa distinção. `TenantId::equals()` e os namespaces preservam o tipo; a coluna SQL usa o valor validado e depende do modelo de armazenamento escolhido.

Para schemas separados, implemente `TenantSchemaResolverInterface` com configuração confiável e faça escape dos identificadores conforme o driver. Para bancos separados, implemente `TenantConnectionResolverInterface` escolhendo conexões de configuração confiável. O núcleo não abre conexões nem exige extensões de banco.

`TenantNamespace` cria nomes lógicos para cache, recursos e caminhos de armazenamento com prefixo tipado. Os segmentos são validados e codificados; o adaptador físico ainda deve impor a raiz do tenant, bloquear escapes por symlink e aplicar autorização.

Consulte `examples/` para formatos de aplicação com coluna compartilhada e conexão separada.

## Autorização

`TenantAccessGuard::assertBelongsToTenant()` recusa um recurso cujo ID não corresponde ao contexto ativo. A biblioteca não concede acesso cross-tenant. A operação administrativa exige uma implementação explícita de `TenantAdministrativeAuthorizationInterface`; autenticação e política são responsabilidade da aplicação.

## Limites

- Sem framework, ORM, autenticação, regras de cobrança/assinatura ou servidores de storage/fila.
- Consultas e operações fora de adaptadores explícitos não são protegidas automaticamente.
- Allowlist de cabeçalhos é configuração, não prova de proxy confiável.
- Domínios IDN devem ser informados em ASCII/Punycode; a biblioteca não converte IDN.
- O status do tenant pode mudar após a criação do contexto; re-resolva em limites sensíveis quando necessário.
- Escape de schema e ciclo de conexão são responsabilidades do adaptador consumidor.

## Desenvolvimento

```sh
composer install
composer check
```

## Licença

MIT. Consulte [LICENSE](LICENSE).
