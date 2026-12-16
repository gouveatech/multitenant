# Project instructions

This repository contains the framework-agnostic `gouveatech/multitenant` PHP library.

- Follow the GouveaTech operational protocol in the parent workspace and run its governance start/reserve command before edits.
- Keep the library compatible with PHP 8.1 through 8.5 and Composer 2.
- Keep runtime dependencies at zero; do not add a framework, ORM, authentication, billing or storage server.
- Preserve explicit tenant boundaries, typed tenant identity, safe failure on ambiguous resolution and Fiber-local scope behavior.
- Never imply that resolving a tenant authorizes access or that unadapted queries are automatically isolated.
- Use bound SQL values and closed identifier allowlists. Do not accept SQL identifiers or query fragments from callers.
- Tests and examples use synthetic data only. Run the documented lint, PHPUnit, PHPStan, Composer validation and audit steps before publishing.
- Do not edit neighboring GouveaTech projects or libraries as part of this repository.
