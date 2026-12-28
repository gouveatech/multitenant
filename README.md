# GouveaTech Multitenant

A framework-agnostic PHP library for tenant resolution, context management and isolation in multi-tenant SaaS applications, with explicit tenant boundaries and zero runtime package dependencies.

Version 0.2.0 is the source-available release. The published `v0.1.0` release remains under its original MIT terms.

- PHP 8.1–8.5, Composer 2 and PSR-4
- Immutable, typed tenant IDs and tenant identity
- Explicit-ID, domain, subdomain, URL-segment and allowlisted-header resolution
- Composite resolution fails on missing, disabled, rejected or conflicting tenant signals
- Nested context scopes with `finally` cleanup and per-Fiber stacks
- Safe tenant ownership checks, SQL bindings and logical cache/storage namespaces
- Interfaces for tenant registries, schemas and database connections

## Installation

```sh
composer require gouveatech/multitenant:^0.2
```

## Resolve a tenant and scope work

```php
<?php

use GouveaTech\Multitenant\DomainName;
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
$resolver = new DomainTenantResolver($registry);
$tenant = $resolver->resolve(new TenantResolutionInput(host: 'ACME.EXAMPLE.TEST:443'))->requireTenant();
$context = new TenantContext($tenant);
$scope = new TenantScope();

$scope->run($context, static function (TenantContext $active): void {
    // Pass $active to services and persistence adapters explicitly.
    echo $active->tenantId()->value();
});
```

`TenantId::fromInteger(42)` and `TenantId::fromText('42')` are different identities. Numeric text is never cast implicitly. Unknown, inactive, malformed and ambiguous tenant inputs fail with specific exceptions when `requireTenant()` is called.

String-based HTTP sources use `TenantIdInputMode::TEXT` by default. Configure `TenantIdInputMode::NUMERIC` explicitly for a subdomain, URL segment or authorized header only when that source's contract defines the value as an integer tenant ID. The explicit-ID resolver accepts an already typed `TenantId` in `TenantResolutionInput`.

## Resolution and trust

Each resolver consumes a `TenantResolutionInput` supplied by the application. The library never reads `$_SERVER`, `$_GET`, `$_POST` or other superglobals. A composite resolver evaluates every applicable configured strategy: two different tenants are ambiguous, and a supplied-but-invalid source cannot silently fall through to another source.

`AllowlistedTenantHeaderPolicy` checks that a header name is configured. It cannot verify network provenance. Use a header only when trusted infrastructure removes client-supplied copies and inserts the authoritative value. Host and path data must also be obtained at the application's intended routing boundary.

Tenant resolution identifies an active tenant; it does **not** authenticate a user or authorize an action.

## Context lifetime and Fibers

`TenantScope::run()` is the only activation operation. It restores the prior nested context in `finally`, including when the callback throws. One `TenantScope` instance keeps independent stacks for the main execution and each current Fiber. A child Fiber does not inherit its creator's context: pass the `TenantContext` explicitly and call `run()` inside that Fiber. Separate PHP processes have separate memory. Sequential worker jobs do not retain ambient state after `run()` returns.

Contexts are immutable identity snapshots, not capabilities. `toArray()` emits only a versioned tenant ID. `fromArray()` resolves that ID against the current registry and refuses missing or disabled tenants. Queue payloads are not signed; workers must authenticate and authorize the job separately.

## Persistence and resource boundaries

### Shared database

`TenantSqlScope` supports the fixed `tenant_id` and `company_id` identifiers. It exposes a fixed predicate and a separately bound value:

```php
$sqlScope = TenantSqlScope::forContext($context, TenantColumn::COMPANY_ID);
$statement = $pdo->prepare('SELECT * FROM invoices WHERE ' . $sqlScope->predicate());
$statement->execute($sqlScope->bindings());
```

Do not insert user input into SQL. The helper scopes only the predicate it returns; it does not wrap arbitrary queries or automatically scope writes. Every query, update, delete and insert path must use the consumer's adapter. If integer and text IDs with the same visible digits coexist, the database schema and adapter must preserve their type distinction; the helper binds the validated raw value, while `TenantId::equals()` and namespaces preserve type.

For separate schemas, implement `TenantSchemaResolverInterface` using trusted configuration and quote identifiers with the database driver's rules. For separate databases, implement `TenantConnectionResolverInterface` and select connections from trusted configuration. The core opens no connections and requires no database extension.

### Cache, storage and jobs

`TenantNamespace` builds cache keys, resource IDs and logical storage paths with a typed tenant prefix. Storage segments are validated and encoded to prevent traversal in the logical name. The storage adapter must still enforce a tenant root, prevent symlink escapes and apply its own authorization.

See `examples/` for shared-column and separate-connection application shapes.

## Authorization

`TenantAccessGuard::assertBelongsToTenant()` denies a resource whose tenant ID does not match the active context. It never grants cross-tenant access. Administrative access is a separate method that requires an explicit `TenantAdministrativeAuthorizationInterface` supplied by the application; this library does not authenticate administrators or define their policy.

## Limits

- No framework, ORM, authentication, authorization model, billing, subscription rules or storage/queue server.
- No automatic protection for SQL or storage operations outside explicit adapters.
- A trusted-header allowlist is configuration, not proof of a trusted proxy.
- IDN conversion is not performed; provide validated ASCII/Punycode domains.
- A context snapshot does not lock tenant status. Re-resolve at security-sensitive boundaries if tenant activation can change during a request.
- Separate-schema identifier quoting and connection lifecycle belong to the consuming adapter.

## Development

```sh
composer install
composer check
```

## License

Starting with `v0.2.0`, this package is source-available under the MIT License,
Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution
Addendum 1.0. The terms permit free use, modification and integration in
commercial software and SaaS, while restricting sale of the library itself or
a substantially equivalent derivative. Retain the included copyright,
license and attribution notices. This combined license is not approved by the
Open Source Initiative.

The published `v0.1.0` release remains under its original MIT terms. See
[LICENSE](LICENSE) for the complete terms for this version.
