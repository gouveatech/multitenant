<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantRegistryException;

/** Syntactically validated schema identifier from trusted application configuration. */
final class TenantSchemaName
{
    private function __construct(public readonly string $value)
    {
    }

    public static function fromTrustedConfiguration(string $value): self
    {
        if (strlen($value) > 63 || preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $value) !== 1) {
            throw new InvalidTenantRegistryException('Tenant schema name is not a valid configured identifier.');
        }

        return new self($value);
    }
}
