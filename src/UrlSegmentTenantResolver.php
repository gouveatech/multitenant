<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantPathException;
use GouveaTech\Multitenant\Internal\TenantLookup;

/** Resolves one explicitly configured, zero-based path segment as a text tenant ID. */
final class UrlSegmentTenantResolver extends AbstractTenantResolver
{
    public function __construct(
        TenantRegistryInterface $registry,
        private readonly int $segmentIndex,
        private readonly TenantIdInputMode $idMode = TenantIdInputMode::TEXT,
    )
    {
        if ($segmentIndex < 0) {
            throw new InvalidTenantPathException('Tenant path segment index must be non-negative.');
        }

        parent::__construct($registry);
    }

    protected function lookup(TenantResolutionInput $input): ?TenantLookup
    {
        if ($input->path === null) {
            return null;
        }

        $path = $input->path;
        if ($path === '' || $path[0] !== '/' || str_contains($path, '//') || preg_match('/[\x00-\x20\x7F?#%\\\\]/', $path) === 1) {
            throw new InvalidTenantPathException('Tenant path must be an origin-form path without query, fragment or encoded separators.');
        }

        $trimmed = substr($path, 1);
        if (str_ends_with($trimmed, '/')) {
            $trimmed = substr($trimmed, 0, -1);
        }
        if ($trimmed === '') {
            return null;
        }

        $segments = explode('/', $trimmed);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidTenantPathException('Tenant path contains an ambiguous or traversing segment.');
            }
        }

        if (!isset($segments[$this->segmentIndex])) {
            return null;
        }

        return TenantLookup::byId(
            $this->idMode->parse($segments[$this->segmentIndex]),
            'url_segment:' . $this->segmentIndex,
            'path_segment:' . $this->segmentIndex,
        );
    }
}
