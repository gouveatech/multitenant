# Threat model

## Purpose and security boundary

The library helps a consumer application identify an active tenant, carry that identity through an explicit scope and construct tenant-specific predicates or logical namespaces. It is a component inside a larger application security boundary. It does not create universal isolation by itself.

## Assets

- Tenant-owned database rows and schema/connection selection.
- Tenant cache entries, resource identifiers and storage objects.
- Tenant identity carried into background jobs.
- The correctness of the active context in nested and concurrent execution.

## Threat actors and failure sources

- An authenticated user intentionally requests an object belonging to another tenant.
- A client forges an HTTP header or supplies a malformed host/path.
- A proxy preserves a client-supplied copy of a purported trusted header.
- An application adapter forgets the tenant predicate or uses a different tenant ID.
- A persistent worker, Fiber or callback leaks context after success or exception.
- A queue payload is replayed, edited or submitted without authorization.
- A tenant registry returns stale, mismatched or inactive tenant data.
- A schema name, connection key or resource path is derived from untrusted input.

## Trust boundaries and controls

| Boundary | Library control | Consumer responsibility |
|---|---|---|
| Request to resolver | Inputs are explicit; no superglobal access; host/path syntax is validated | Choose the correct framework routing values and trusted-proxy configuration |
| Header to tenant ID | Header name must be authorized by an explicit policy; ID syntax is validated | Strip client copies at the edge, authenticate the proxy and pass only the authoritative value |
| Resolver to registry | Typed IDs, normalized domains, active-tenant check and explicit result statuses | Implement a tenant registry with correct company/domain mappings and current status |
| Context to callback | Nested `try/finally` restoration and separate Fiber stacks per scope instance | Pass context to new Fibers explicitly and do not assume scope crosses processes |
| Context to database | Closed column enum and separate bound value | Apply helper/adapters to every read and write; choose schema representation that preserves ID types |
| Context to schema/connection | Typed interfaces and validated schema identifier | Map through trusted configuration and use driver-specific identifier quoting |
| Context to cache/storage | Typed tenant prefix, encoded resource IDs and encoded path segments | Enforce physical roots, permissions, symlink policy and resource-level authorization |
| Job payload | Versioned typed ID and fresh registry lookup | Authenticate/authorize the job; sign or protect the queue payload when required |
| Cross-tenant resource | Constant-time typed identity comparison and deny by default | Authenticate the principal and call the guard for every protected operation |
| Administrative access | Separate API requires an explicit authorization interface | Authenticate the administrator and implement a narrow policy; no built-in bypass exists |

## Non-goals

- Authentication, sessions, user-to-tenant membership, role management or administrative identity.
- Automatic SQL rewriting, ORM behavior, database connection creation or migrations.
- Automatic protection of queries, caches, storage or jobs that do not use consumer adapters.
- Trusted-proxy detection, DNS ownership verification, IDNA conversion or host routing configuration.
- Billing, subscriptions, commercial plan gates or compliance claims.

## Residual risks

- Correct syntax does not prove that a host or header came from a trusted source.
- A valid tenant context does not prove that the current user may access that tenant or resource.
- `TenantSqlScope` cannot ensure a consumer applied the predicate to every query. The consumer schema must preserve numeric/text ID distinctions when both are used.
- A validated schema name still needs safe driver-specific quoting and a trusted mapping.
- Encoded logical storage paths do not defend against symlink escapes or incorrect storage roots.
- A context snapshot can become stale if tenant status changes after resolution.
- Queue payload serialization is not cryptographic integrity protection.

## Safe integration checklist

1. Authenticate the caller and choose request fields at a trusted application boundary.
2. Resolve one active tenant and reject non-resolved results.
3. Activate a `TenantContext` with `TenantScope::run()` and pass it to services explicitly.
4. Apply tenant checks in every persistence and resource adapter; bind values and allowlist identifiers.
5. Keep administrative authorization separate and explicit.
6. Re-resolve worker/job context, validate tenant status and authorize the job before processing.
