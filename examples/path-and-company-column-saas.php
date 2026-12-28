<?php

declare(strict_types=1);

use GouveaTech\Multitenant\InMemoryTenantRegistry;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantAccessGuard;
use GouveaTech\Multitenant\TenantColumn;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantIdInputMode;
use GouveaTech\Multitenant\TenantNamespace;
use GouveaTech\Multitenant\TenantResolutionInput;
use GouveaTech\Multitenant\TenantScope;
use GouveaTech\Multitenant\TenantSqlScope;
use GouveaTech\Multitenant\UrlSegmentTenantResolver;

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    $autoload = dirname(__DIR__, 3) . '/autoload.php';
}
require $autoload;

$companyId = TenantId::fromInteger(7821);
$otherCompanyId = TenantId::fromInteger(7822);
$registry = new InMemoryTenantRegistry([new Tenant($companyId), new Tenant($otherCompanyId)]);
$tenant = (new UrlSegmentTenantResolver($registry, 1, TenantIdInputMode::NUMERIC))
    ->resolve(new TenantResolutionInput(path: '/portal/7821/orders'))
    ->requireTenant();
$context = new TenantContext($tenant);
$scope = new TenantScope();

$scope->run($context, static function (TenantContext $active) use ($otherCompanyId): void {
    $sqlScope = TenantSqlScope::forContext($active, TenantColumn::COMPANY_ID);
    $query = 'UPDATE orders SET reviewed = :reviewed WHERE ' . $sqlScope->predicate();
    $bindings = [':reviewed' => true] + $sqlScope->bindings();

    echo $query . PHP_EOL;
    echo json_encode($bindings, JSON_THROW_ON_ERROR) . PHP_EOL;
    echo (new TenantNamespace($active))->resourceId('order', 'A/7821') . PHP_EOL;

    $guard = new TenantAccessGuard();
    $guard->assertBelongsToTenant($active, $active->tenantId());
    echo 'same-company resource check passed' . PHP_EOL;

    try {
        $guard->assertBelongsToTenant($active, $otherCompanyId);
    } catch (\GouveaTech\Multitenant\Exception\TenantAccessDeniedException) {
        echo 'cross-company resource refused' . PHP_EOL;
    }
});
