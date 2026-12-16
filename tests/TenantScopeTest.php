<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use Fiber;
use GouveaTech\Multitenant\Exception\TenantContextMissingException;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantScope;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TenantScopeTest extends TestCase
{
    public function testRequiredContextFailsWhenNoScopeIsActive(): void
    {
        $scope = new TenantScope();

        self::assertNull($scope->current());
        $this->expectException(TenantContextMissingException::class);
        $scope->requireCurrent();
    }

    public function testNestedScopesRestoreTheOuterContextAfterReturnAndException(): void
    {
        $outer = new TenantContext(new Tenant(TenantId::fromText('outer')));
        $inner = new TenantContext(new Tenant(TenantId::fromText('inner')));
        $scope = new TenantScope();

        $scope->run($outer, function () use ($scope, $inner, $outer): void {
            self::assertTrue($outer->tenantId()->equals($scope->requireCurrent()->tenantId()));
            try {
                $scope->run($inner, function () use ($scope, $inner): void {
                    self::assertTrue($inner->tenantId()->equals($scope->requireCurrent()->tenantId()));
                    throw new RuntimeException('synthetic failure');
                });
            } catch (RuntimeException $exception) {
                self::assertSame('synthetic failure', $exception->getMessage());
            }

            self::assertTrue($outer->tenantId()->equals($scope->requireCurrent()->tenantId()));
        });

        self::assertNull($scope->current());
    }

    public function testSequentialWorkerJobsDoNotRetainAmbientContext(): void
    {
        $scope = new TenantScope();
        $first = new TenantContext(new Tenant(TenantId::fromText('first')));
        $second = new TenantContext(new Tenant(TenantId::fromText('second')));

        foreach ([$first, $second] as $context) {
            $scope->run($context, static function (TenantContext $active) use ($scope): void {
                self::assertTrue($active->tenantId()->equals($scope->requireCurrent()->tenantId()));
            });
            self::assertNull($scope->current());
        }
    }

    public function testFibersHaveIndependentStacksWhileOneFiberIsSuspended(): void
    {
        $scope = new TenantScope();
        $contextA = new TenantContext(new Tenant(TenantId::fromText('fiber-a')));
        $contextB = new TenantContext(new Tenant(TenantId::fromText('fiber-b')));
        $observed = [];

        $fiberA = new Fiber(function () use ($scope, $contextA, &$observed): string {
            $scope->run($contextA, function () use ($scope, &$observed): void {
                $observed[] = $scope->requireCurrent()->tenantId()->value();
                Fiber::suspend('a-paused');
                $observed[] = $scope->requireCurrent()->tenantId()->value();
            });

            return $scope->current() === null ? 'clean' : 'leaked';
        });

        $fiberB = new Fiber(function () use ($scope, $contextB, &$observed): string {
            $scope->run($contextB, function () use ($scope, &$observed): void {
                $observed[] = $scope->requireCurrent()->tenantId()->value();
                Fiber::suspend('b-paused');
                $observed[] = $scope->requireCurrent()->tenantId()->value();
            });

            return $scope->current() === null ? 'clean' : 'leaked';
        });

        self::assertSame('a-paused', $fiberA->start());
        self::assertNull($scope->current());
        self::assertSame('b-paused', $fiberB->start());
        self::assertNull($scope->current());
        $fiberA->resume();
        $fiberB->resume();

        self::assertSame(['fiber-a', 'fiber-b', 'fiber-a', 'fiber-b'], $observed);
        self::assertSame('clean', $fiberA->getReturn());
        self::assertSame('clean', $fiberB->getReturn());
    }

    public function testNewFiberDoesNotInheritTheCreatorContext(): void
    {
        $scope = new TenantScope();
        $context = new TenantContext(new Tenant(TenantId::fromText('parent')));
        $childSawContext = true;

        $scope->run($context, function () use ($scope, &$childSawContext): void {
            $fiber = new Fiber(function () use ($scope, &$childSawContext): void {
                $childSawContext = $scope->current() !== null;
            });
            $fiber->start();
        });

        self::assertFalse($childSawContext);
        self::assertNull($scope->current());
    }
}
