<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Resolves explicit input to a result; a resolved tenant is not an authorization decision. */
interface TenantResolverInterface
{
    /** Malformed, missing, rejected and ambiguous inputs are represented by result status and exception. */
    public function resolve(TenantResolutionInput $input): TenantResolutionResult;
}
