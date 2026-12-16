<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Internal\TenantLookup;

final class DomainTenantResolver extends AbstractTenantResolver
{
    protected function lookup(TenantResolutionInput $input): ?TenantLookup
    {
        if ($input->host === null) {
            return null;
        }

        return TenantLookup::byDomain(DomainName::fromHost($input->host), 'domain', 'host');
    }
}
