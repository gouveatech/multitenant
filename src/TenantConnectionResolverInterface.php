<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Selects an existing application-owned database connection for a tenant. */
interface TenantConnectionResolverInterface
{
    /** Returns a connection selected from trusted application configuration for this tenant. */
    public function connectionFor(TenantContext $context): object;
}
