# Contributing

## Development requirements

- PHP 8.1 or newer
- Composer 2

## Checks

```sh
composer install
composer check
```

Tests use synthetic tenant IDs and in-memory registries. Do not include customer data, production database dumps, credentials or live service calls in tests or examples.

Keep public APIs documented, preserve PHP 8.1 compatibility, and add a test for each behavior or failure mode changed. Runtime dependencies require explicit project approval and are not accepted for the core library.
