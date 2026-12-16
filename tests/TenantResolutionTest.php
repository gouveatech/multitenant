<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use GouveaTech\Multitenant\AllowlistedTenantHeaderPolicy;
use GouveaTech\Multitenant\CompositeTenantResolver;
use GouveaTech\Multitenant\DomainName;
use GouveaTech\Multitenant\DomainTenantResolver;
use GouveaTech\Multitenant\Exception\AmbiguousTenantResolutionException;
use GouveaTech\Multitenant\Exception\InvalidTenantDomainException;
use GouveaTech\Multitenant\Exception\InvalidTenantHeaderException;
use GouveaTech\Multitenant\Exception\InvalidTenantPathException;
use GouveaTech\Multitenant\Exception\InvalidTenantRegistryException;
use GouveaTech\Multitenant\Exception\TenantDisabledException;
use GouveaTech\Multitenant\Exception\TenantNotApplicableException;
use GouveaTech\Multitenant\Exception\TenantNotFoundException;
use GouveaTech\Multitenant\Exception\UntrustedTenantHeaderException;
use GouveaTech\Multitenant\ExplicitTenantIdResolver;
use GouveaTech\Multitenant\HeaderTenantResolver;
use GouveaTech\Multitenant\InMemoryTenantRegistry;
use GouveaTech\Multitenant\SubdomainTenantResolver;
use GouveaTech\Multitenant\Tenant;
use GouveaTech\Multitenant\TenantId;
use GouveaTech\Multitenant\TenantIdInputMode;
use GouveaTech\Multitenant\TenantResolutionInput;
use GouveaTech\Multitenant\TenantResolutionStatus;
use GouveaTech\Multitenant\UrlSegmentTenantResolver;
use PHPUnit\Framework\TestCase;

final class TenantResolutionTest extends TestCase
{
    use AssertThrows;

    public function testExplicitIdResolutionPreservesNumericAndTextTypes(): void
    {
        $resolver = new ExplicitTenantIdResolver($this->registry());
        $integerResult = $resolver->resolve(new TenantResolutionInput(tenantId: $this->numericId()));
        $textResult = $resolver->resolve(new TenantResolutionInput(tenantId: $this->textId()));

        self::assertSame(TenantResolutionStatus::RESOLVED, $integerResult->status());
        self::assertTrue($this->numericId()->equals($integerResult->requireTenant()->id));
        self::assertTrue($this->textId()->equals($textResult->requireTenant()->id));
        self::assertNotSame($integerResult->requireTenant()->id->canonicalValue(), $textResult->requireTenant()->id->canonicalValue());
    }

    public function testDomainResolverNormalizesCaseTrailingDotAndPort(): void
    {
        $resolver = new DomainTenantResolver($this->registry());
        $result = $resolver->resolve(new TenantResolutionInput(host: 'ACME.EXAMPLE.TEST.:8443'));

        self::assertSame(TenantResolutionStatus::RESOLVED, $result->status());
        self::assertTrue($this->textId()->equals($result->requireTenant()->id));
        self::assertSame('acme.example.test', DomainName::fromHost('ACME.EXAMPLE.TEST:443')->value);
    }

    public function testMalformedAndIpHostsAreRejected(): void
    {
        $resolver = new DomainTenantResolver($this->registry());

        foreach (['bad..example.test', 'a.example.test:70000', '127.0.0.1', 'user@example.test', 'é.example.test'] as $host) {
            $result = $resolver->resolve(new TenantResolutionInput(host: $host));
            self::assertSame(TenantResolutionStatus::REJECTED, $result->status(), $host);
            self::assertInstanceOf(InvalidTenantDomainException::class, $result->exceptionOrNull());
        }
    }

    public function testSubdomainResolverUsesExactlyOneTextLabel(): void
    {
        $resolver = new SubdomainTenantResolver($this->registry(), DomainName::fromHost('example.test'));

        self::assertTrue($this->textId()->equals($resolver->resolve(new TenantResolutionInput(host: 'acme.example.test'))->requireTenant()->id));
        self::assertSame(
            'north',
            $resolver->resolve(new TenantResolutionInput(host: 'north.example.test'))->requireTenant()->id->value(),
        );
        self::assertSame(TenantResolutionStatus::NOT_APPLICABLE, $resolver->resolve(new TenantResolutionInput(host: 'example.test'))->status());
        self::assertSame(TenantResolutionStatus::NOT_APPLICABLE, $resolver->resolve(new TenantResolutionInput(host: 'a.b.example.test'))->status());
    }

    public function testUrlSegmentUsesConfiguredPositionAndRejectsTraversalAndEncoding(): void
    {
        $resolver = new UrlSegmentTenantResolver($this->registry(), 1);
        $result = $resolver->resolve(new TenantResolutionInput(path: '/portal/acme/invoices'));

        self::assertTrue($this->textId()->equals($result->requireTenant()->id));
        self::assertSame(TenantResolutionStatus::NOT_APPLICABLE, $resolver->resolve(new TenantResolutionInput(path: '/'))->status());

        foreach (['/portal/../acme', '/portal//acme', '/portal/%61cme', '/portal/acme?next=x', 'https://example.test/acme'] as $path) {
            $rejected = $resolver->resolve(new TenantResolutionInput(path: $path));
            self::assertSame(TenantResolutionStatus::REJECTED, $rejected->status(), $path);
            self::assertInstanceOf(InvalidTenantPathException::class, $rejected->exceptionOrNull());
        }
    }

    public function testNumericHttpIdentifiersRequireAnExplicitParsingMode(): void
    {
        $numericRegistry = new InMemoryTenantRegistry([new Tenant(TenantId::fromInteger(7821))]);
        $textResolver = new UrlSegmentTenantResolver($numericRegistry, 1);
        $numericResolver = new UrlSegmentTenantResolver($numericRegistry, 1, TenantIdInputMode::NUMERIC);

        self::assertSame(
            TenantResolutionStatus::NOT_FOUND,
            $textResolver->resolve(new TenantResolutionInput(path: '/portal/7821/orders'))->status(),
        );
        self::assertSame(
            TenantResolutionStatus::RESOLVED,
            $numericResolver->resolve(new TenantResolutionInput(path: '/portal/7821/orders'))->status(),
        );
        self::assertSame(
            TenantResolutionStatus::REJECTED,
            $numericResolver->resolve(new TenantResolutionInput(path: '/portal/07821/orders'))->status(),
        );
    }

    public function testHeaderResolverRequiresAnAuthorizedNameAndExplicitValue(): void
    {
        $policy = new AllowlistedTenantHeaderPolicy(['X-Tenant-ID']);
        $resolver = new HeaderTenantResolver($this->registry(), $policy, 'x-tenant-id');
        $result = $resolver->resolve(new TenantResolutionInput(headers: ['X-Tenant-ID' => 'acme']));

        self::assertTrue($this->textId()->equals($result->requireTenant()->id));

        $untrusted = new HeaderTenantResolver(
            $this->registry(),
            new AllowlistedTenantHeaderPolicy(['X-Other']),
            'X-Tenant-ID',
        );
        $rejected = $untrusted->resolve(new TenantResolutionInput(headers: ['x-tenant-id' => 'acme']));
        self::assertSame(TenantResolutionStatus::REJECTED, $rejected->status());
        self::assertInstanceOf(UntrustedTenantHeaderException::class, $rejected->exceptionOrNull());
    }

    public function testHeaderInputRejectsDuplicateCaseVariantsAndControlCharacters(): void
    {
        foreach ([
            ['X-Tenant-ID' => 'acme', 'x-tenant-id' => 'other'],
            ['X-Tenant-ID' => "acme\r\nX-Admin: true"],
            ['bad name' => 'acme'],
        ] as $headers) {
            $this->assertThrows(InvalidTenantHeaderException::class, static fn () => new TenantResolutionInput(headers: $headers));
        }
    }

    public function testCompositeAllowsSameHostToBeInterpretedAsDomainOrSubdomain(): void
    {
        $resolver = new CompositeTenantResolver([
            new DomainTenantResolver($this->registry()),
            new SubdomainTenantResolver($this->registry(), DomainName::fromHost('example.test')),
        ]);
        $result = $resolver->resolve(new TenantResolutionInput(host: 'north.example.test'));

        self::assertSame(TenantResolutionStatus::RESOLVED, $result->status());
        self::assertSame('north', $result->requireTenant()->id->value());
        self::assertSame(['domain', 'subdomain'], $result->sources());
    }

    public function testCompositeRejectsConflictingIndependentInputsAndDoesNotFallback(): void
    {
        $resolver = new CompositeTenantResolver([
            new ExplicitTenantIdResolver($this->registry()),
            new DomainTenantResolver($this->registry()),
        ]);
        $conflict = $resolver->resolve(new TenantResolutionInput(tenantId: $this->numericId(), host: 'acme.example.test'));
        self::assertSame(TenantResolutionStatus::AMBIGUOUS, $conflict->status());
        self::assertInstanceOf(AmbiguousTenantResolutionException::class, $conflict->exceptionOrNull());

        $unknownExplicit = $resolver->resolve(new TenantResolutionInput(
            tenantId: TenantId::fromText('missing'),
            host: 'acme.example.test',
        ));
        self::assertSame(TenantResolutionStatus::AMBIGUOUS, $unknownExplicit->status());

        $untrustedHeader = new CompositeTenantResolver([
            new DomainTenantResolver($this->registry()),
            new HeaderTenantResolver($this->registry(), new AllowlistedTenantHeaderPolicy(['X-Other']), 'X-Tenant-ID'),
        ]);
        $headerResult = $untrustedHeader->resolve(new TenantResolutionInput(
            host: 'acme.example.test',
            headers: ['X-Tenant-ID' => 'acme'],
        ));
        self::assertSame(TenantResolutionStatus::REJECTED, $headerResult->status());
        self::assertInstanceOf(UntrustedTenantHeaderException::class, $headerResult->exceptionOrNull());
    }

    public function testMissingUnknownAndInactiveTenantsFailClosed(): void
    {
        $resolver = new ExplicitTenantIdResolver($this->registry());
        $missing = $resolver->resolve(new TenantResolutionInput());
        self::assertSame(TenantResolutionStatus::NOT_APPLICABLE, $missing->status());
        $this->assertThrows(TenantNotApplicableException::class, static fn () => $missing->requireTenant());

        $unknown = $resolver->resolve(new TenantResolutionInput(tenantId: TenantId::fromText('unknown')));
        self::assertSame(TenantResolutionStatus::NOT_FOUND, $unknown->status());
        self::assertInstanceOf(TenantNotFoundException::class, $unknown->exceptionOrNull());

        $disabled = $resolver->resolve(new TenantResolutionInput(tenantId: TenantId::fromText('disabled')));
        self::assertSame(TenantResolutionStatus::REJECTED, $disabled->status());
        self::assertInstanceOf(TenantDisabledException::class, $disabled->exceptionOrNull());
    }

    public function testRegistryRejectsDuplicateNormalizedDomainsAndUnknownMappings(): void
    {
        $tenant = new Tenant($this->textId());

        foreach ([
            [
                ['domain' => 'acme.example.test', 'tenantId' => $this->textId()],
                ['domain' => 'ACME.EXAMPLE.TEST.', 'tenantId' => $this->textId()],
            ],
            [['domain' => 'missing.example.test', 'tenantId' => TenantId::fromText('missing')]],
        ] as $mappings) {
            $this->assertThrows(InvalidTenantRegistryException::class, static fn () => new InMemoryTenantRegistry([$tenant], $mappings));
        }
    }

    private function numericId(): TenantId
    {
        return TenantId::fromInteger(42);
    }

    private function textId(): TenantId
    {
        return TenantId::fromText('acme');
    }

    private function registry(): InMemoryTenantRegistry
    {
        $numericId = $this->numericId();
        $textId = $this->textId();
        $northId = TenantId::fromText('north');

        return new InMemoryTenantRegistry(
            [new Tenant($numericId), new Tenant($textId), new Tenant($northId), new Tenant(TenantId::fromText('disabled'), false)],
            [
                ['domain' => 'acme.example.test', 'tenantId' => $textId],
                ['domain' => 'north.example.test', 'tenantId' => $northId],
            ],
        );
    }
}
