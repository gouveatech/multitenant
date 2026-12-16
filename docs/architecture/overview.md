# Architecture

## Request and isolation flow

```mermaid
flowchart LR
    A[Framework or HTTP adapter] -->|explicit input| B[TenantResolutionInput]
    B --> C[TenantResolverInterface]
    C --> D[TenantRegistryInterface]
    D --> E[active Tenant]
    E --> F[TenantContext]
    F --> G[TenantScope]
    G --> H[application services]
    H --> I[TenantSqlScope and persistence adapter]
    H --> J[connection or schema resolver]
    H --> K[TenantNamespace]
```

The library owns identity and explicit scoping primitives. The framework adapter owns request extraction, the registry owns tenant data, and application adapters own database, cache, storage, authentication and authorization behavior.

## Identity model

`TenantId` has an explicit type: integer IDs use `fromInteger()` or `fromNumericString()`, and textual IDs use `fromText()`. The canonical identity includes the type, so integer `42` differs from text `42`. Values are validated as bounded ASCII to keep comparisons and serialized payloads deterministic. Implicit casts, magic string conversion and locale-sensitive normalization are absent.

`Tenant` and `TenantContext` are immutable. A context contains an active tenant snapshot and is not a user credential, authorization decision or lock on tenant state. The consumer re-resolves at boundaries where current activation state matters.

## Resolution

`TenantResolverInterface` accepts `TenantResolutionInput` and returns `TenantResolutionResult`. Strategies are separate classes:

| Strategy | Input | Lookup |
|---|---|---|
| `ExplicitTenantIdResolver` | `TenantId` | exact typed ID |
| `DomainTenantResolver` | host | normalized registered domain |
| `SubdomainTenantResolver` | host and configured base domain | one DNS label as text by default; numeric parsing is explicit |
| `UrlSegmentTenantResolver` | origin-form path and configured zero-based index | one path segment as text by default; numeric parsing is explicit |
| `HeaderTenantResolver` | explicit header map, header name and allowlist policy | exact text ID by default; numeric parsing is explicit |

`CompositeTenantResolver` evaluates every applicable strategy. Different resolved identities fail as ambiguous. A rejected or missing identity from a separate input source cannot be ignored. Domain and subdomain strategies may both inspect the same host: an exact-domain miss can be refined by the subdomain interpretation of that same evidence. Header allowlisting checks configuration only; deployment must establish the header's provenance.

The built-in `InMemoryTenantRegistry` is immutable and suitable for examples and small programs. Production applications implement `TenantRegistryInterface` backed by their own trusted storage.

## Context lifecycle and concurrency

`TenantScope::run()` pushes a context, executes a callback and pops it in `finally`. Nested calls restore the prior context. A `WeakMap` keyed by the currently executing `Fiber` stores each Fiber's stack; main execution has a separate stack. The state belongs to the `TenantScope` instance, never to a static property. Each PHP process has independent memory.

Context is not inherited by a new Fiber automatically. Pass the immutable context explicitly and activate it inside the new Fiber. Sequential worker executions see an empty scope after each callback, including callbacks that throw. A consumer must not share mutable request services across Fibers unless those services have their own concurrency guarantees.

## Data isolation extension points

### Shared database and tenant columns

`TenantSqlScope` generates a predicate using only `TenantColumn::TENANT_ID` or `TenantColumn::COMPANY_ID`; its ID is returned separately as a bound value. The consuming adapter applies the predicate to every read and write. The helper does not parse SQL, add filters to arbitrary statements or create an ORM.

If text and integer identities with identical visible values coexist, the database representation must preserve the distinction. The helper passes the validated raw value to match the consumer's schema; typed identity comparison and namespace generation remain distinct in the library.

### Separate schemas or databases

Implement `TenantSchemaResolverInterface` to map an active context to a syntactically validated `TenantSchemaName` from trusted configuration. Quote the identifier according to the chosen database driver; SQL bind parameters do not bind identifiers. Implement `TenantConnectionResolverInterface` to select a connection from trusted application configuration. The library does not open or cache connections.

### Cache, storage and jobs

`TenantNamespace` builds deterministic names with a prefix derived from the typed canonical tenant ID. Cache keys, logical resource IDs and storage segments are separated and encoded. It performs no I/O. Filesystem adapters still need a tenant root, symlink protection, permissions and authorization.

`TenantContext::toArray()` contains a version and typed tenant ID only. `fromArray()` looks up the current tenant and rejects unknown or inactive identities. The payload has no signature; queues and workers must validate the job's principal and permissions independently.

## Extension rules

- Add framework-specific adapters in consumer applications or separate packages, not to the core.
- Add persistence adapters only with a documented contract that always binds values and fails closed.
- Keep resolution, authentication and authorization as separate operations.
- Never claim that a consumer query or storage operation is protected if it bypasses its adapter.
