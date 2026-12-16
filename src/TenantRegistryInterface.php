<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/**
 * Read-only source of tenant records and domain mappings.
 * Implementations must return an exact tenant identity or null and must not fall back to another tenant.
 */
interface TenantRegistryInterface
{
    /** Returns the exact typed ID match, or null if no tenant has that identity. */
    public function findById(TenantId $id): ?Tenant;

    /** Returns the exact normalized domain mapping, or null if no tenant owns that domain. */
    public function findByDomain(DomainName $domain): ?Tenant;
}
