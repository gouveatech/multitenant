<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantHeaderException;

/** Explicit request data. This class never reads PHP superglobals. */
final class TenantResolutionInput
{
    /** @var array<string, string> Lowercase header names mapped to their exact values. */
    private array $headers = [];

    /**
     * @param array<array-key, mixed> $headers
     */
    public function __construct(
        public readonly ?TenantId $tenantId = null,
        public readonly ?string $host = null,
        public readonly ?string $path = null,
        array $headers = [],
    ) {
        foreach ($headers as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                throw new InvalidTenantHeaderException('Tenant headers must map string names to string values.');
            }

            $normalizedName = self::normalizeHeaderName($name);
            if (isset($this->headers[$normalizedName])) {
                throw new InvalidTenantHeaderException('Duplicate tenant header names are ambiguous.');
            }

            if (strlen($value) > 1024 || preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $value) === 1) {
                throw new InvalidTenantHeaderException('Tenant header value contains invalid characters.');
            }

            $this->headers[$normalizedName] = $value;
        }
    }

    public function headerValue(string $name): ?string
    {
        return $this->headers[self::normalizeHeaderName($name)] ?? null;
    }

    private static function normalizeHeaderName(string $name): string
    {
        if (strlen($name) > 128 || preg_match('/\A[!#$%\x27*+.^_`|~0-9A-Za-z-]+\z/D', $name) !== 1) {
            throw new InvalidTenantHeaderException('Tenant header name is invalid.');
        }

        return strtolower($name);
    }
}
