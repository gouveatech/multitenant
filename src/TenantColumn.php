<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** SQL identifiers are a closed allowlist; arbitrary identifiers are never accepted. */
enum TenantColumn: string
{
    case TENANT_ID = 'tenant_id';
    case COMPANY_ID = 'company_id';
}
