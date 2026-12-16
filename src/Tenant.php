<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

final class Tenant
{
    public function __construct(
        public readonly TenantId $id,
        public readonly bool $active = true,
    ) {
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
