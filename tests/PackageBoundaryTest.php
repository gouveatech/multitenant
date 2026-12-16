<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantScope;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

final class PackageBoundaryTest extends TestCase
{
    public function testPublishedManifestHasNoRuntimePackages(): void
    {
        $root = dirname(__DIR__);
        $manifest = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $lock = json_decode((string) file_get_contents($root . '/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($manifest) || !is_array($lock)) {
            throw new RuntimeException('Composer metadata must decode to objects.');
        }

        $requirements = $manifest['require'] ?? null;
        $autoload = $manifest['autoload'] ?? null;
        $runtimePackages = $lock['packages'] ?? null;
        if (!is_array($requirements) || !is_array($autoload) || !is_array($runtimePackages)) {
            throw new RuntimeException('Composer metadata is missing expected object sections.');
        }

        $psr4 = $autoload['psr-4'] ?? null;
        if (!is_array($psr4)) {
            throw new RuntimeException('Composer PSR-4 metadata is missing.');
        }

        self::assertSame('gouveatech/multitenant', $manifest['name'] ?? null);
        self::assertSame(['php' => '^8.1'], $requirements);
        self::assertSame(['GouveaTech\\Multitenant\\' => 'src/'], $psr4);
        self::assertSame([], $runtimePackages);
    }

    public function testTenantIdentityAndContextPropertiesAreReadonly(): void
    {
        foreach ([
            [TenantId::class, 'type'],
            [TenantId::class, 'value'],
            [Tenant::class, 'id'],
            [Tenant::class, 'active'],
            [TenantContext::class, 'tenant'],
        ] as [$class, $property]) {
            $reflection = new ReflectionProperty($class, $property);
            self::assertTrue($reflection->isReadOnly(), $class . '::$' . $property);
        }
    }

    public function testScopeHasNoStaticTenantState(): void
    {
        self::assertSame([], (new ReflectionClass(TenantScope::class))->getStaticProperties());
    }
}
