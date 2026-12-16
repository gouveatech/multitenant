<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantHeaderException;

/** Allows only configured header names. Infrastructure must still prevent client spoofing. */
final class AllowlistedTenantHeaderPolicy implements TenantHeaderAuthorizationPolicyInterface
{
    /** @var array<string, true> */
    private array $authorizedNames = [];

    /** @param array<array-key, mixed> $headerNames */
    public function __construct(array $headerNames)
    {
        if (!array_is_list($headerNames) || $headerNames === []) {
            throw new InvalidTenantHeaderException('At least one authorized tenant header name is required.');
        }

        foreach ($headerNames as $headerName) {
            if (!is_string($headerName) || strlen($headerName) > 128
                || preg_match('/\A[!#$%\x27*+.^_`|~0-9A-Za-z-]+\z/D', $headerName) !== 1
            ) {
                throw new InvalidTenantHeaderException('Authorized tenant header name is invalid.');
            }

            $this->authorizedNames[strtolower($headerName)] = true;
        }
    }

    public function isAuthorized(string $headerName): bool
    {
        return isset($this->authorizedNames[strtolower($headerName)]);
    }
}
