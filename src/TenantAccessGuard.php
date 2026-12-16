<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\TenantAccessDeniedException;

/** Safe-by-default ownership checks. Administrative access always requires an explicit application policy. */
final class TenantAccessGuard
{
    public function assertBelongsToTenant(TenantContext $context, TenantId $resourceTenantId): void
    {
        if (!TenantIdentity::same($context->tenantId(), $resourceTenantId)) {
            throw new TenantAccessDeniedException('Resource belongs to a different tenant.');
        }
    }

    public function assertAdministrativeAccess(
        TenantContext $actor,
        TenantId $targetTenantId,
        TenantAdministrativeAuthorizationInterface $authorization,
    ): void {
        if (!$authorization->allows($actor, $targetTenantId)) {
            throw new TenantAccessDeniedException('Administrative tenant access was not authorized.');
        }
    }
}
