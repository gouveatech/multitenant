<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant\Tests;

use GouveaTech\Multitenant\Exception\InvalidTenantIdException;
use GouveaTech\Multitenant\TenantId;
use PHPUnit\Framework\TestCase;

final class TenantIdTest extends TestCase
{
    use AssertThrows;

    public function testIntegerAndTextIdentifiersWithTheSameDigitsAreDifferent(): void
    {
        $integer = TenantId::fromInteger(42);
        $text = TenantId::fromText('42');

        self::assertFalse($integer->equals($text));
        self::assertSame('integer:42', $integer->canonicalValue());
        self::assertSame('text:42', $text->canonicalValue());
    }

    public function testNumericStringSupportsValuesBeyondPhpIntegerRange(): void
    {
        $value = str_repeat('9', 128);

        self::assertSame($value, TenantId::fromNumericString($value)->value());
    }

    public function testNumericIdentifiersRejectNegativeAndNonCanonicalForms(): void
    {
        foreach ([-1, -500] as $value) {
            $this->assertThrows(InvalidTenantIdException::class, static fn () => TenantId::fromInteger($value));
        }

        foreach (['', '00', '01', '-1', '+1', '1.0', '1e2', str_repeat('1', 129)] as $value) {
            $this->assertThrows(InvalidTenantIdException::class, static fn () => TenantId::fromNumericString($value));
        }
    }

    public function testTextIdentifierIsBoundedAsciiAndRejectsSqlSyntax(): void
    {
        self::assertSame('north-clinic.1_a', TenantId::fromText('north-clinic.1_a')->value());

        foreach (['', ' leading', 'a/b', "a\0b", "a\n", 'a OR 1=1', str_repeat('x', 129), 'cafè'] as $value) {
            $this->assertThrows(InvalidTenantIdException::class, static fn () => TenantId::fromText($value));
        }
    }

    public function testTypedIdentifierArrayRoundTripPreservesKind(): void
    {
        $integer = TenantId::fromInteger(7);
        $text = TenantId::fromText('7');

        self::assertTrue($integer->equals(TenantId::fromArray($integer->toArray())));
        self::assertTrue($text->equals(TenantId::fromArray($text->toArray())));
        self::assertFalse(TenantId::fromArray($integer->toArray())->equals(TenantId::fromArray($text->toArray())));
    }
}
