<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Internal;

use GouveaTech\Multitenant\TenantContext;
use LogicException;

/** @internal Mutable stack owned by one TenantScope execution lane. */
final class TenantContextStack
{
    /** @var list<TenantContext> */
    private array $contexts = [];

    public function current(): ?TenantContext
    {
        if ($this->contexts === []) {
            return null;
        }

        return $this->contexts[array_key_last($this->contexts)];
    }

    public function push(TenantContext $context): void
    {
        $this->contexts[] = $context;
    }

    public function popExpected(TenantContext $context): void
    {
        $current = $this->current();
        if ($current !== $context) {
            throw new LogicException('Tenant context stack was modified out of order.');
        }

        array_pop($this->contexts);
    }

    public function isEmpty(): bool
    {
        return $this->contexts === [];
    }
}
