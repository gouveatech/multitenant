<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\AmbiguousTenantResolutionException;
use GouveaTech\Multitenant\Exception\TenantException;
use GouveaTech\Multitenant\Exception\TenantNotApplicableException;
use GouveaTech\Multitenant\Exception\TenantNotFoundException;

/** Immutable resolution outcome; it never implies authorization. */
final class TenantResolutionResult
{
    /** @param list<string> $sources
     *  @param list<string> $evidenceKeys
     */
    private function __construct(
        private readonly TenantResolutionStatus $status,
        private readonly ?Tenant $tenant,
        private readonly array $sources,
        private readonly array $evidenceKeys,
        private readonly ?TenantException $exception,
    ) {
    }

    /** @param list<string> $sources
     *  @param list<string> $evidenceKeys
     */
    public static function resolved(Tenant $tenant, array $sources, array $evidenceKeys = []): self
    {
        return new self(TenantResolutionStatus::RESOLVED, $tenant, self::uniqueSources($sources), self::uniqueSources($evidenceKeys), null);
    }

    public static function notApplicable(string $source): self
    {
        return new self(TenantResolutionStatus::NOT_APPLICABLE, null, [$source], [], null);
    }

    /** @param list<string> $sources
     *  @param list<string> $evidenceKeys
     */
    public static function notFound(array $sources, array $evidenceKeys = []): self
    {
        return new self(
            TenantResolutionStatus::NOT_FOUND,
            null,
            self::uniqueSources($sources),
            self::uniqueSources($evidenceKeys),
            new TenantNotFoundException('No registered tenant matched the supplied identity.'),
        );
    }

    /** @param list<string> $sources
     *  @param list<string> $evidenceKeys
     */
    public static function rejected(TenantException $exception, array $sources, array $evidenceKeys = []): self
    {
        return new self(TenantResolutionStatus::REJECTED, null, self::uniqueSources($sources), self::uniqueSources($evidenceKeys), $exception);
    }

    /** @param list<string> $sources
     *  @param list<string> $evidenceKeys
     */
    public static function ambiguous(array $sources, array $evidenceKeys = []): self
    {
        return new self(
            TenantResolutionStatus::AMBIGUOUS,
            null,
            self::uniqueSources($sources),
            self::uniqueSources($evidenceKeys),
            new AmbiguousTenantResolutionException('Resolution inputs did not identify exactly one tenant.'),
        );
    }

    public function status(): TenantResolutionStatus
    {
        return $this->status;
    }

    public function isResolved(): bool
    {
        return $this->status === TenantResolutionStatus::RESOLVED;
    }

    public function tenantOrNull(): ?Tenant
    {
        return $this->tenant;
    }

    /** @return list<string> */
    public function sources(): array
    {
        return $this->sources;
    }

    /** @return list<string> */
    public function evidenceKeys(): array
    {
        return $this->evidenceKeys;
    }

    public function exceptionOrNull(): ?TenantException
    {
        return $this->exception;
    }

    public function requireTenant(): Tenant
    {
        if ($this->tenant !== null) {
            return $this->tenant;
        }

        throw $this->exception ?? new TenantNotApplicableException('No tenant resolution strategy matched the supplied input.');
    }

    /** @param list<string> $sources
     *  @return list<string>
     */
    private static function uniqueSources(array $sources): array
    {
        return array_values(array_unique($sources));
    }
}
