<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Internal\TenantLookup;

final class SubdomainTenantResolver extends AbstractTenantResolver
{
    public function __construct(
        TenantRegistryInterface $registry,
        private readonly DomainName $baseDomain,
        private readonly TenantIdInputMode $idMode = TenantIdInputMode::TEXT,
    )
    {
        parent::__construct($registry);
    }

    protected function lookup(TenantResolutionInput $input): ?TenantLookup
    {
        if ($input->host === null) {
            return null;
        }

        $host = DomainName::fromHost($input->host)->value;
        $suffix = '.' . $this->baseDomain->value;
        if (!str_ends_with($host, $suffix)) {
            return null;
        }

        $prefix = substr($host, 0, -strlen($suffix));
        if ($prefix === '' || str_contains($prefix, '.')) {
            return null;
        }

        return TenantLookup::byId($this->idMode->parse($prefix), 'subdomain', 'host');
    }
}
