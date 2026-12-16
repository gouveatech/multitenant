<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use GouveaTech\Multitenant\Exception\TenantContextSerializationException;
use GouveaTech\Multitenant\Exception\TenantDisabledException;
use GouveaTech\Multitenant\Exception\TenantNotFoundException;
use GouveaTech\Multitenant\InMemoryTenantRegistry;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use PHPUnit\Framework\TestCase;

final class TenantContextTest extends TestCase
{
    use AssertThrows;

    public function testSerializedContextContainsOnlyVersionAndTypedTenantId(): void
    {
        $tenant = new Tenant(TenantId::fromText('acme'));
        $context = new TenantContext($tenant);
        $payload = $context->toArray();

        self::assertSame(['version' => 1, 'tenant_id' => ['type' => 'text', 'value' => 'acme']], $payload);
        self::assertTrue($tenant->id->equals(TenantContext::fromArray($payload, new InMemoryTenantRegistry([$tenant]))->tenantId()));
    }

    public function testSerializedContextMustResolveCurrentActiveTenant(): void
    {
        $id = TenantId::fromInteger(8);
        $payload = ['version' => 1, 'tenant_id' => $id->toArray()];

        $this->assertThrows(
            TenantNotFoundException::class,
            static fn () => TenantContext::fromArray($payload, new InMemoryTenantRegistry([])),
        );

        $this->assertThrows(
            TenantDisabledException::class,
            static fn () => TenantContext::fromArray($payload, new InMemoryTenantRegistry([new Tenant($id, false)])),
        );
    }

    public function testMalformedPayloadsAreRejected(): void
    {
        foreach ([[], ['version' => 2, 'tenant_id' => ['type' => 'text', 'value' => 'acme']], ['version' => 1, 'tenant_id' => ['type' => 'integer', 'value' => '01']]] as $payload) {
            $this->assertThrows(
                TenantContextSerializationException::class,
                static fn () => TenantContext::fromArray($payload, new InMemoryTenantRegistry([])),
            );
        }
    }
}
