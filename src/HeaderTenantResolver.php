<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantHeaderException;
use GouveaTech\Multitenant\Exception\UntrustedTenantHeaderException;
use GouveaTech\Multitenant\Internal\TenantLookup;

/** Resolves a header supplied explicitly by the application, never from a superglobal. */
final class HeaderTenantResolver extends AbstractTenantResolver
{
    private readonly string $headerName;

    public function __construct(
        TenantRegistryInterface $registry,
        private readonly TenantHeaderAuthorizationPolicyInterface $policy,
        string $headerName,
        private readonly TenantIdInputMode $idMode = TenantIdInputMode::TEXT,
    ) {
        if (strlen($headerName) > 128 || preg_match('/\A[!#$%\x27*+.^_`|~0-9A-Za-z-]+\z/D', $headerName) !== 1) {
            throw new InvalidTenantHeaderException('Tenant header name is invalid.');
        }

        $this->headerName = strtolower($headerName);
        parent::__construct($registry);
    }

    protected function lookup(TenantResolutionInput $input): ?TenantLookup
    {
        $value = $input->headerValue($this->headerName);
        if ($value === null) {
            return null;
        }

        if (!$this->policy->isAuthorized($this->headerName)) {
            throw new UntrustedTenantHeaderException('Configured tenant header is not authorized by policy.');
        }

        return TenantLookup::byId($this->idMode->parse($value), 'authorized_header:' . $this->headerName, 'header:' . $this->headerName);
    }
}
