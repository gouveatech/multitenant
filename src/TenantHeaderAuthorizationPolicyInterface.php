<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Application policy that allowlists header names configured for tenant hints. */
interface TenantHeaderAuthorizationPolicyInterface
{
    /** Indicates configuration intent only; this does not authenticate the network source or strip spoofed values. */
    public function isAuthorized(string $headerName): bool;
}
