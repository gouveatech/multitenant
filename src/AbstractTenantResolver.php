<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantRegistryException;
use GouveaTech\Multitenant\Exception\TenantDisabledException;
use GouveaTech\Multitenant\Exception\TenantException;
use GouveaTech\Multitenant\Internal\TenantLookup;

abstract class AbstractTenantResolver implements TenantResolverInterface
{
    public function __construct(protected readonly TenantRegistryInterface $registry)
    {
    }

    final public function resolve(TenantResolutionInput $input): TenantResolutionResult
    {
        try {
            $lookup = $this->lookup($input);
        } catch (TenantException $exception) {
            return TenantResolutionResult::rejected($exception, [$this->sourceName()], [$this->evidenceKey()]);
        }

        if ($lookup === null) {
            return TenantResolutionResult::notApplicable($this->sourceName());
        }

        $tenant = $lookup->find($this->registry);
        if ($tenant === null) {
            return TenantResolutionResult::notFound([$lookup->source], [$lookup->evidenceKey]);
        }

        if (!$lookup->matchesReturnedTenant($tenant)) {
            return TenantResolutionResult::rejected(
                new InvalidTenantRegistryException('Registry returned a tenant that does not match the requested identity.'),
                [$lookup->source],
                [$lookup->evidenceKey],
            );
        }

        if (!$tenant->isActive()) {
            return TenantResolutionResult::rejected(
                new TenantDisabledException('The resolved tenant is inactive.'),
                [$lookup->source],
                [$lookup->evidenceKey],
            );
        }

        return TenantResolutionResult::resolved($tenant, [$lookup->source], [$lookup->evidenceKey]);
    }

    abstract protected function lookup(TenantResolutionInput $input): ?TenantLookup;

    protected function sourceName(): string
    {
        return static::class;
    }

    protected function evidenceKey(): string
    {
        return static::class;
    }
}
