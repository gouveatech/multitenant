<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use GouveaTech\Multitenant\Exception\InvalidTenantNamespaceException;
use GouveaTech\Multitenant\Exception\TenantAccessDeniedException;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantAccessGuard;
use GouveaTech\Multitenant\TenantAdministrativeAuthorizationInterface;
use GouveaTech\Multitenant\TenantColumn;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantNamespace;
use GouveaTech\Multitenant\TenantSchemaName;
use GouveaTech\Multitenant\TenantSqlScope;
use PHPUnit\Framework\TestCase;

final class TenantIsolationTest extends TestCase
{
    use AssertThrows;

    public function testOwnershipGuardAcceptsOnlyTheSameTypedTenantIdentity(): void
    {
        $context = new TenantContext(new Tenant(TenantId::fromInteger(5)));
        $guard = new TenantAccessGuard();
        $guard->assertBelongsToTenant($context, TenantId::fromInteger(5));

        foreach ([TenantId::fromInteger(6), TenantId::fromText('5')] as $otherId) {
            $this->assertThrows(TenantAccessDeniedException::class, static fn () => $guard->assertBelongsToTenant($context, $otherId));
        }
    }

    public function testAdministrativeAccessRequiresExplicitApplicationPolicy(): void
    {
        $context = new TenantContext(new Tenant(TenantId::fromText('operator')));
        $target = TenantId::fromText('customer');
        $guard = new TenantAccessGuard();
        $deny = new class implements TenantAdministrativeAuthorizationInterface {
            public function allows(TenantContext $actor, TenantId $targetTenantId): bool
            {
                return false;
            }
        };
        $allow = new class implements TenantAdministrativeAuthorizationInterface {
            public function allows(TenantContext $actor, TenantId $targetTenantId): bool
            {
                return $actor->tenantId()->equals(TenantId::fromText('operator'))
                    && $targetTenantId->equals(TenantId::fromText('customer'));
            }
        };

        $this->assertThrows(
            TenantAccessDeniedException::class,
            static fn () => $guard->assertAdministrativeAccess($context, $target, $deny),
        );

        $guard->assertAdministrativeAccess($context, $target, $allow);
    }

    public function testSqlScopeUsesOnlyAllowlistedColumnAndSeparatelyBoundValue(): void
    {
        $context = new TenantContext(new Tenant(TenantId::fromText('clinic-5')));

        $tenantScope = TenantSqlScope::forContext($context, TenantColumn::TENANT_ID);
        self::assertSame('tenant_id = :__gt_tenant_scope', $tenantScope->predicate());
        self::assertSame([':__gt_tenant_scope' => 'clinic-5'], $tenantScope->bindings());

        $companyScope = TenantSqlScope::forContext($context, TenantColumn::COMPANY_ID);
        self::assertSame('company_id = :__gt_tenant_scope', $companyScope->predicate());
        self::assertSame([':__gt_tenant_scope' => 'clinic-5'], $companyScope->bindings());
        self::assertStringNotContainsString('clinic-5', $tenantScope->predicate());
    }

    public function testMaliciousSqlIdentityCannotBeConstructed(): void
    {
        foreach (["1' OR '1'='1", '1 OR 1=1', 'tenant_id; DROP TABLE users'] as $value) {
            $this->assertThrows(
                \GouveaTech\Multitenant\Exception\InvalidTenantIdException::class,
                static fn () => TenantId::fromText($value),
            );
        }
    }

    public function testCacheAndResourceNamespacesPreserveTypeAndAvoidCollisions(): void
    {
        $integer = new TenantNamespace(new TenantContext(new Tenant(TenantId::fromInteger(1))));
        $text = new TenantNamespace(new TenantContext(new Tenant(TenantId::fromText('1'))));

        self::assertNotSame($integer->prefix(), $text->prefix());
        self::assertNotSame($integer->cacheKey('dashboard'), $text->cacheKey('dashboard'));
        self::assertNotSame(
            $integer->resourceId('a/b', 'c'),
            $integer->resourceId('a', 'b/c'),
        );
    }

    public function testLogicalStoragePathEncodesSegmentsAndRejectsTraversal(): void
    {
        $namespace = new TenantNamespace(new TenantContext(new Tenant(TenantId::fromText('acme'))));
        $path = $namespace->storagePath(['exports', 'monthly report.csv']);

        self::assertStringStartsWith($namespace->prefix() . '/storage/', $path);
        self::assertStringNotContainsString('monthly report.csv', $path);

        foreach ([[], ['..'], ['.'], ['a/b'], ['a\\b'], ["x\0y"], [str_repeat('x', 513)]] as $segments) {
            $this->assertThrows(InvalidTenantNamespaceException::class, static fn () => $namespace->storagePath($segments));
        }
    }

    public function testSchemaNamesAreValidatedBeforeAdapterQuoting(): void
    {
        self::assertSame('tenant_north', TenantSchemaName::fromTrustedConfiguration('tenant_north')->value);

        $this->assertThrows(
            \GouveaTech\Multitenant\Exception\InvalidTenantRegistryException::class,
            static fn () => TenantSchemaName::fromTrustedConfiguration('tenant;DROP'),
        );
    }
}
