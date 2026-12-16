<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

use GouveaTech\Multitenant\Exception\InvalidTenantIdException;

/**
 * Explicitly typed tenant identity. Integer 42 and text "42" are distinct.
 */
final class TenantId
{
    private const MAX_LENGTH = 128;

    private function __construct(
        private readonly TenantIdType $type,
        private readonly string $value,
    ) {
    }

    public static function fromInteger(int $value): self
    {
        if ($value < 0) {
            throw new InvalidTenantIdException('Integer tenant IDs must be non-negative.');
        }

        return new self(TenantIdType::INTEGER, (string) $value);
    }

    /** Numeric database IDs represented as decimal strings, including values beyond PHP_INT_MAX. */
    public static function fromNumericString(string $value): self
    {
        if (strlen($value) > self::MAX_LENGTH || preg_match('/\A(?:0|[1-9][0-9]*)\z/D', $value) !== 1) {
            throw new InvalidTenantIdException('Numeric tenant ID must be canonical, non-negative decimal text.');
        }

        return new self(TenantIdType::INTEGER, $value);
    }

    /** Text IDs deliberately remain text even when their contents are numeric. */
    public static function fromText(string $value): self
    {
        if (strlen($value) > self::MAX_LENGTH || preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/D', $value) !== 1) {
            throw new InvalidTenantIdException('Text tenant ID must use 1 to 128 ASCII letters, digits, dots, underscores or hyphens.');
        }

        return new self(TenantIdType::TEXT, $value);
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        if (count($data) !== 2 || !isset($data['type'], $data['value']) || !is_string($data['type']) || !is_string($data['value'])) {
            throw new InvalidTenantIdException('Serialized tenant ID has an invalid shape.');
        }

        return match ($data['type']) {
            TenantIdType::INTEGER->value => self::fromNumericString($data['value']),
            TenantIdType::TEXT->value => self::fromText($data['value']),
            default => throw new InvalidTenantIdException('Serialized tenant ID has an unknown type.'),
        };
    }

    public function type(): TenantIdType
    {
        return $this->type;
    }

    /** Returns the exact validated value without implicit type conversion. */
    public function value(): string
    {
        return $this->value;
    }

    /** A stable representation that preserves the integer/text distinction. */
    public function canonicalValue(): string
    {
        return $this->type->value . ':' . $this->value;
    }

    public function equals(self $other): bool
    {
        return hash_equals($this->canonicalValue(), $other->canonicalValue());
    }

    /** @return array{type: string, value: string} */
    public function toArray(): array
    {
        return ['type' => $this->type->value, 'value' => $this->value];
    }
}
