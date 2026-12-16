<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Implemented by the consuming application after authenticating its administrative principal. */
/** Application-owned authorization policy for an explicitly requested cross-tenant operation. */
interface TenantAdministrativeAuthorizationInterface
{
    /** The application must authenticate the actor before evaluating this policy. */
    public function allows(TenantContext $actor, TenantId $targetTenantId): bool;
}
