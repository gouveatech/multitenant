<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Internal\TenantLookup;

final class ExplicitTenantIdResolver extends AbstractTenantResolver
{
    protected function lookup(TenantResolutionInput $input): ?TenantLookup
    {
        if ($input->tenantId === null) {
            return null;
        }

        return TenantLookup::byId($input->tenantId, 'explicit_id', 'explicit_id');
    }
}
