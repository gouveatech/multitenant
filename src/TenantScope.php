<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use Fiber;
use GouveaTech\Multitenant\Exception\TenantContextMissingException;
use GouveaTech\Multitenant\Internal\TenantContextStack;
use LogicException;
use WeakMap;

/**
 * Explicit, fiber-local context activation. No static or process-global tenant state is used.
 */
final class TenantScope
{
    private TenantContextStack $mainStack;

    /** @var WeakMap<object, TenantContextStack> */
    private WeakMap $fiberStacks;

    public function __construct()
    {
        $this->mainStack = new TenantContextStack();
        $this->fiberStacks = new WeakMap();
    }

    public function current(): ?TenantContext
    {
        return $this->stackForCurrentExecution(false)?->current();
    }

    public function requireCurrent(): TenantContext
    {
        return $this->current() ?? throw new TenantContextMissingException('This operation requires an active tenant context.');
    }

    /**
     * Activates the context for the callback and restores the prior context in every exit path.
     * The callback receives the context explicitly as its first argument.
     *
     * @template TResult
     * @param callable(TenantContext): TResult $callback
     * @return TResult
     */
    public function run(TenantContext $context, callable $callback): mixed
    {
        $fiber = Fiber::getCurrent();
        $stack = $this->stackForCurrentExecution(true);
        if ($stack === null) {
            throw new LogicException('Tenant scope could not initialize its execution stack.');
        }

        $stack->push($context);

        try {
            return $callback($context);
        } finally {
            $stack->popExpected($context);
            if ($fiber !== null && $stack->isEmpty()) {
                unset($this->fiberStacks[$fiber]);
            }
        }
    }

    private function stackForCurrentExecution(bool $create): ?TenantContextStack
    {
        $fiber = Fiber::getCurrent();
        if ($fiber === null) {
            return $this->mainStack;
        }

        if (isset($this->fiberStacks[$fiber])) {
            return $this->fiberStacks[$fiber];
        }

        if (!$create) {
            return null;
        }

        $stack = new TenantContextStack();
        $this->fiberStacks[$fiber] = $stack;

        return $stack;
    }
}
