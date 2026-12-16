<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Internal;

use GouveaTech\Multitenant\DomainName;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantRegistryInterface;

/** @internal A validated lookup emitted by one resolution strategy. */
final class TenantLookup
{
    private function __construct(
        public readonly TenantId|DomainName $identity,
        public readonly string $source,
        public readonly string $evidenceKey,
    ) {
    }

    public static function byId(TenantId $id, string $source, string $evidenceKey): self
    {
        return new self($id, $source, $evidenceKey);
    }

    public static function byDomain(DomainName $domain, string $source, string $evidenceKey): self
    {
        return new self($domain, $source, $evidenceKey);
    }

    public function find(TenantRegistryInterface $registry): ?Tenant
    {
        if ($this->identity instanceof TenantId) {
            return $registry->findById($this->identity);
        }

        return $registry->findByDomain($this->identity);
    }

    public function matchesReturnedTenant(Tenant $tenant): bool
    {
        return !($this->identity instanceof TenantId) || $this->identity->equals($tenant->id);
    }
}
