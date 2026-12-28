<?php

declare(strict_types=1);

use GouveaTech\Multitenant\InMemoryTenantRegistry;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantConnectionResolverInterface;
use GouveaTech\Multitenant\TenantContext;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantResolutionInput;
use GouveaTech\Multitenant\TenantSchemaName;
use GouveaTech\Multitenant\TenantSchemaResolverInterface;
use GouveaTech\Multitenant\TenantScope;
use GouveaTech\Multitenant\TenantIdInputMode;
use GouveaTech\Multitenant\UrlSegmentTenantResolver;

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    $autoload = dirname(__DIR__, 3) . '/autoload.php';
}
require $autoload;

/** Synthetic handles stand in for application-owned database connections. */
final class ExampleConnectionHandle
{
    public function __construct(public readonly string $configurationName)
    {
    }
}

final class ExampleConnectionResolver implements TenantConnectionResolverInterface
{
    /** @param array<string, ExampleConnectionHandle> $connectionsByTenant */
    public function __construct(private readonly array $connectionsByTenant)
    {
    }

    public function connectionFor(TenantContext $context): ExampleConnectionHandle
    {
        return $this->connectionsByTenant[$context->tenantId()->canonicalValue()]
            ?? throw new \RuntimeException('No configured connection exists for this tenant.');
    }
}

final class ExampleSchemaResolver implements TenantSchemaResolverInterface
{
    /** @param array<string, string> $schemasByTenant */
    public function __construct(private readonly array $schemasByTenant)
    {
    }

    public function schemaFor(TenantContext $context): TenantSchemaName
    {
        $configuredSchema = $this->schemasByTenant[$context->tenantId()->canonicalValue()]
            ?? throw new \RuntimeException('No configured schema exists for this tenant.');

        return TenantSchemaName::fromTrustedConfiguration($configuredSchema);
    }
}

$workspaceId = TenantId::fromText('workspace-a');
$registry = new InMemoryTenantRegistry([new Tenant($workspaceId)]);
$tenant = (new UrlSegmentTenantResolver($registry, 1, TenantIdInputMode::TEXT))
    ->resolve(new TenantResolutionInput(path: '/workspace/workspace-a/projects'))
    ->requireTenant();
$context = new TenantContext($tenant);
$connections = new ExampleConnectionResolver([
    $workspaceId->canonicalValue() => new ExampleConnectionHandle('db-workspace-a'),
]);
$schemas = new ExampleSchemaResolver([
    $workspaceId->canonicalValue() => 'schema_workspace_a',
]);

(new TenantScope())->run($context, static function (TenantContext $active) use ($connections, $schemas): void {
    $connection = $connections->connectionFor($active);
    $schema = $schemas->schemaFor($active);

    echo 'configured connection: ' . $connection->configurationName . PHP_EOL;
    echo 'validated schema: ' . $schema->value . PHP_EOL;
});

// This example uses synthetic handles only. The consumer owns real connections and transaction policy.
