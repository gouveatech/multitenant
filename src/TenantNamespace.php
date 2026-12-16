<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantNamespaceException;

/** Produces logical tenant namespaces without performing cache or filesystem I/O. */
final class TenantNamespace
{
    private const MAX_KEY_LENGTH = 512;
    private const MAX_PATH_SEGMENTS = 32;

    public function __construct(private readonly TenantContext $context)
    {
    }

    public function prefix(): string
    {
        return 'tenant/' . self::encode($this->context->tenantId()->canonicalValue());
    }

    public function cacheKey(string $key): string
    {
        self::assertOpaqueValue($key, 'Cache key');

        return $this->prefix() . '/cache/' . $key;
    }

    public function resourceId(string $resourceType, string $resourceId): string
    {
        self::assertOpaqueValue($resourceType, 'Resource type');
        self::assertOpaqueValue($resourceId, 'Resource ID');

        return $this->prefix() . '/resources/' . self::encode($resourceType) . '/' . self::encode($resourceId);
    }

    /**
     * @param array<array-key, mixed> $segments
     */
    public function storagePath(array $segments): string
    {
        if (!array_is_list($segments) || $segments === [] || count($segments) > self::MAX_PATH_SEGMENTS) {
            throw new InvalidTenantNamespaceException('Logical storage path must contain 1 to 32 segments.');
        }

        $encoded = [];
        foreach ($segments as $segment) {
            if (!is_string($segment)) {
                throw new InvalidTenantNamespaceException('Storage path segments must be strings.');
            }

            self::assertOpaqueValue($segment, 'Storage path segment');
            if ($segment === '.' || $segment === '..' || str_contains($segment, '/') || str_contains($segment, '\\')) {
                throw new InvalidTenantNamespaceException('Storage path segment is invalid.');
            }

            $encoded[] = self::encode($segment);
        }

        return $this->prefix() . '/storage/' . implode('/', $encoded);
    }

    private static function assertOpaqueValue(string $value, string $label): void
    {
        if ($value === '' || strlen($value) > self::MAX_KEY_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw new InvalidTenantNamespaceException($label . ' is empty, too long or contains control characters.');
        }
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
