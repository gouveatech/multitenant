<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantDomainException;

/** A normalized ASCII DNS name. IDNs must be supplied in their ASCII/Punycode form. */
final class DomainName
{
    private function __construct(public readonly string $value)
    {
    }

    /** Accepts a DNS host, optionally followed by a numeric port. */
    public static function fromHost(string $host): self
    {
        if ($host === '' || strlen($host) > 260 || preg_match('/[\x00-\x20\x7F\/\\\\@?#]/', $host) === 1) {
            throw new InvalidTenantDomainException('Tenant host is invalid.');
        }

        $domain = $host;
        if (substr_count($host, ':') === 1) {
            [$domain, $port] = explode(':', $host, 2);
            if (preg_match('/\A[0-9]{1,5}\z/D', $port) !== 1 || (int) $port < 1 || (int) $port > 65535) {
                throw new InvalidTenantDomainException('Tenant host port is invalid.');
            }
        } elseif (str_contains($host, ':')) {
            throw new InvalidTenantDomainException('IP literal hosts are not tenant domains.');
        }

        if (str_ends_with($domain, '.')) {
            $domain = substr($domain, 0, -1);
        }

        if ($domain === '' || strlen($domain) > 253 || preg_match('/\A[A-Za-z0-9.-]+\z/D', $domain) !== 1) {
            throw new InvalidTenantDomainException('Tenant domain must be an ASCII DNS name.');
        }

        $normalized = strtolower($domain);
        if (filter_var($normalized, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            throw new InvalidTenantDomainException('IP literal hosts are not tenant domains.');
        }

        foreach (explode('.', $normalized) as $label) {
            if (strlen($label) > 63 || preg_match('/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\z/D', $label) !== 1) {
                throw new InvalidTenantDomainException('Tenant domain contains an invalid DNS label.');
            }
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return hash_equals($this->value, $other->value);
    }
}
