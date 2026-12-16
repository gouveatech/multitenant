<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\AmbiguousTenantResolutionException;
use GouveaTech\Multitenant\Exception\TenantDisabledException;
use GouveaTech\Multitenant\Exception\InvalidTenantResolverConfigurationException;

/**
 * Resolves all configured strategies and accepts only a single, consistent tenant identity.
 * A supplied but invalid source never falls back silently to another source.
 */
final class CompositeTenantResolver implements TenantResolverInterface
{
    /** @var list<TenantResolverInterface> */
    private array $resolvers;

    /** @param array<array-key, mixed> $resolvers */
    public function __construct(array $resolvers)
    {
        if (!array_is_list($resolvers) || $resolvers === []) {
            throw new InvalidTenantResolverConfigurationException('Composite resolver requires a non-empty list of resolvers.');
        }

        $validatedResolvers = [];
        foreach ($resolvers as $resolver) {
            if (!$resolver instanceof TenantResolverInterface) {
                throw new InvalidTenantResolverConfigurationException('Composite resolver contains an invalid resolver.');
            }

            $validatedResolvers[] = $resolver;
        }

        $this->resolvers = $validatedResolvers;
    }

    public function resolve(TenantResolutionInput $input): TenantResolutionResult
    {
        $applicable = [];
        foreach ($this->resolvers as $resolver) {
            $result = $resolver->resolve($input);
            if ($result->status() !== TenantResolutionStatus::NOT_APPLICABLE) {
                $applicable[] = $result;
            }
        }

        if ($applicable === []) {
            return TenantResolutionResult::notApplicable('composite');
        }

        $sources = [];
        $resolved = [];
        $failures = [];
        $resolvedEvidence = [];
        $allEvidence = [];
        foreach ($applicable as $result) {
            $sources = array_merge($sources, $result->sources());
            $allEvidence = array_merge($allEvidence, $result->evidenceKeys());
            if ($result->isResolved()) {
                $resolved[] = $result->tenantOrNull();
                $resolvedEvidence = array_merge($resolvedEvidence, $result->evidenceKeys());
            } else {
                $failures[] = $result;
            }
        }

        if ($failures !== []) {
            if ($resolved !== []) {
                foreach ($failures as $failure) {
                    if ($failure->status() !== TenantResolutionStatus::NOT_FOUND) {
                        if ($failure->status() === TenantResolutionStatus::REJECTED) {
                            return TenantResolutionResult::rejected(
                                $failure->exceptionOrNull() ?? new AmbiguousTenantResolutionException('A tenant source was rejected.'),
                                $sources,
                                $allEvidence,
                            );
                        }

                        return TenantResolutionResult::ambiguous($sources, $allEvidence);
                    }

                    if (array_intersect($failure->evidenceKeys(), $resolvedEvidence) === []) {
                        return TenantResolutionResult::ambiguous($sources, $allEvidence);
                    }
                }
            } else {
                foreach ($failures as $failure) {
                    if ($failure->status() === TenantResolutionStatus::AMBIGUOUS) {
                        return TenantResolutionResult::ambiguous($sources, $allEvidence);
                    }
                    if ($failure->status() === TenantResolutionStatus::REJECTED) {
                        return TenantResolutionResult::rejected(
                            $failure->exceptionOrNull() ?? new AmbiguousTenantResolutionException('A tenant source was rejected.'),
                            $sources,
                            $allEvidence,
                        );
                    }
                }

                return TenantResolutionResult::notFound($sources, $allEvidence);
            }
        }

        $first = $resolved[0];
        if (!$first instanceof Tenant) {
            return TenantResolutionResult::ambiguous($sources, $allEvidence);
        }

        if (!$first->isActive()) {
            return TenantResolutionResult::rejected(new TenantDisabledException('The resolved tenant is inactive.'), $sources, $allEvidence);
        }

        foreach (array_slice($resolved, 1) as $tenant) {
            if (!$tenant instanceof Tenant || !$first->id->equals($tenant->id)) {
                return TenantResolutionResult::ambiguous($sources, $allEvidence);
            }

            if (!$tenant->isActive()) {
                return TenantResolutionResult::rejected(new TenantDisabledException('The resolved tenant is inactive.'), $sources, $allEvidence);
            }
        }

        return TenantResolutionResult::resolved($first, $sources, $allEvidence);
    }
}
