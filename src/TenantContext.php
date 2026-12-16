<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\TenantContextSerializationException;
use GouveaTech\Multitenant\Exception\TenantDisabledException;
use GouveaTech\Multitenant\Exception\TenantNotFoundException;
use GouveaTech\Multitenant\Exception\InvalidTenantRegistryException;
use Throwable;

/** Immutable tenant identity snapshot. It does not represent authorization. */
final class TenantContext
{
    public function __construct(public readonly Tenant $tenant)
    {
        if (!$tenant->isActive()) {
            throw new TenantDisabledException('An inactive tenant cannot be activated.');
        }
    }

    public function tenantId(): TenantId
    {
        return $this->tenant->id;
    }

    /** @return array{version: int, tenant_id: array{type: string, value: string}} */
    public function toArray(): array
    {
        return ['version' => 1, 'tenant_id' => $this->tenant->id->toArray()];
    }

    /**
     * Rehydrates only after looking up the tenant again. Job payloads are identity hints, not signed credentials.
     *
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload, TenantRegistryInterface $registry): self
    {
        if (count($payload) !== 2 || ($payload['version'] ?? null) !== 1 || !isset($payload['tenant_id']) || !is_array($payload['tenant_id'])) {
            throw new TenantContextSerializationException('Serialized tenant context has an invalid shape.');
        }

        try {
            $id = TenantId::fromArray($payload['tenant_id']);
        } catch (Throwable $exception) {
            throw new TenantContextSerializationException('Serialized tenant context contains an invalid identity.', 0, $exception);
        }

        $tenant = $registry->findById($id);
        if ($tenant === null) {
            throw new TenantNotFoundException('Serialized tenant context references an unknown tenant.');
        }

        if (!$id->equals($tenant->id)) {
            throw new InvalidTenantRegistryException('Registry returned a tenant that does not match the serialized identity.');
        }

        return new self($tenant);
    }
}
