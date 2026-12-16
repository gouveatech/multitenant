# Security policy

## Reporting a vulnerability

Use [GitHub Private Vulnerability Reporting](https://github.com/gouveatech/multitenant/security/advisories/new) for a report. Do not publish exploit details in a public issue before a fix is available.

## Scope and supported versions

Security fixes target the latest supported release. The initial release supports PHP 8.1 through 8.5.

## Security boundaries

This library provides tenant identity, resolution, context scoping and explicit isolation helpers. It does not authenticate users, authorize business actions, secure a proxy, wrap arbitrary SQL, or isolate queries that bypass consumer adapters. Applications must authenticate principals, authorize every operation and enforce tenant scope in every persistence path.

Header allowlists validate configured names; they do not prove that a trusted proxy stripped client-supplied copies. Domain and URL inputs must come from the application's intended routing boundary. Job context payloads are unsigned identity hints and must be resolved and authorized again by the worker.
