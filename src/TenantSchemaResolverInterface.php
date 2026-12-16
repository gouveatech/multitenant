<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Resolves a configured schema name without executing or interpolating SQL. */
interface TenantSchemaResolverInterface
{
    /** The consumer must quote the returned identifier using its database driver's rules. */
    public function schemaFor(TenantContext $context): TenantSchemaName;
}
