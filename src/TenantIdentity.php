<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Centralizes type-preserving identity comparison. */
final class TenantIdentity
{
    private function __construct()
    {
    }

    public static function same(TenantId $left, TenantId $right): bool
    {
        return $left->equals($right);
    }
}
