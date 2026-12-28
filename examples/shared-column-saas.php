<?php

declare(strict_types=1);

use GouveaTech\Multitenant\CompositeTenantResolver;
use GouveaTech\Multitenant\DomainName;
use GouveaTech\Multitenant\DomainTenantResolver;
use GouveaTech\Multitenant\InMemoryTenantRegistry;
use GouveaTech\Multitenant\SubdomainTenantResolver;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantColumn;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantNamespace;
use GouveaTech\Multitenant\TenantResolutionInput;
use GouveaTech\Multitenant\TenantScope;
use GouveaTech\Multitenant\TenantSqlScope;

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    $autoload = dirname(__DIR__, 3) . '/autoload.php';
}
require $autoload;

$clinicId = TenantId::fromText('north-clinic');
$registry = new InMemoryTenantRegistry(
    [new Tenant($clinicId)],
    [['domain' => 'north.example.test', 'tenantId' => $clinicId]],
);
$resolver = new CompositeTenantResolver([
    new DomainTenantResolver($registry),
    new SubdomainTenantResolver($registry, DomainName::fromHost('example.test')),
]);
$tenant = $resolver->resolve(new TenantResolutionInput(host: 'NORTH.EXAMPLE.TEST:443'))->requireTenant();
$context = new TenantContext($tenant);
$scope = new TenantScope();

$scope->run($context, static function (TenantContext $active): void {
    $sqlScope = TenantSqlScope::forContext($active, TenantColumn::TENANT_ID);
    $query = 'SELECT id, subject FROM tickets WHERE ' . $sqlScope->predicate();
    $namespace = new TenantNamespace($active);

    echo $query . PHP_EOL;
    echo json_encode($sqlScope->bindings(), JSON_THROW_ON_ERROR) . PHP_EOL;
    echo $namespace->cacheKey('dashboard:open-tickets') . PHP_EOL;
    echo $namespace->storagePath(['exports', 'monthly report.csv']) . PHP_EOL;
});
