<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantRegistryException;

/** Immutable registry useful for tests, examples and small applications. */
final class InMemoryTenantRegistry implements TenantRegistryInterface
{
    /** @var array<string, Tenant> */
    private array $tenantsById = [];

    /** @var array<string, Tenant> */
    private array $tenantsByDomain = [];

    /**
     * @param array<array-key, mixed> $tenants
     * @param array<array-key, mixed> $domainMappings
     */
    public function __construct(array $tenants, array $domainMappings = [])
    {
        if (!array_is_list($tenants) || !array_is_list($domainMappings)) {
            throw new InvalidTenantRegistryException('Registry entries must be provided as lists.');
        }

        foreach ($tenants as $tenant) {
            if (!$tenant instanceof Tenant) {
                throw new InvalidTenantRegistryException('Registry contains an invalid tenant entry.');
            }

            $key = $tenant->id->canonicalValue();
            if (isset($this->tenantsById[$key])) {
                throw new InvalidTenantRegistryException('Registry contains a duplicate tenant ID.');
            }

            $this->tenantsById[$key] = $tenant;
        }

        foreach ($domainMappings as $mapping) {
            if (!is_array($mapping) || count($mapping) !== 2
                || !array_key_exists('domain', $mapping) || !array_key_exists('tenantId', $mapping)
                || !is_string($mapping['domain']) || !$mapping['tenantId'] instanceof TenantId
            ) {
                throw new InvalidTenantRegistryException('Registry contains an invalid domain mapping.');
            }

            $domain = DomainName::fromHost($mapping['domain']);
            $tenantKey = $mapping['tenantId']->canonicalValue();
            $tenant = $this->tenantsById[$tenantKey] ?? null;
            if ($tenant === null) {
                throw new InvalidTenantRegistryException('A domain mapping references an unknown tenant.');
            }

            if (isset($this->tenantsByDomain[$domain->value])) {
                throw new InvalidTenantRegistryException('Registry contains a duplicate normalized domain.');
            }

            $this->tenantsByDomain[$domain->value] = $tenant;
        }
    }

    public function findById(TenantId $id): ?Tenant
    {
        return $this->tenantsById[$id->canonicalValue()] ?? null;
    }

    public function findByDomain(DomainName $domain): ?Tenant
    {
        return $this->tenantsByDomain[$domain->value] ?? null;
    }
}
