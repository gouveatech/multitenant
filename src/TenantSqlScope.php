<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** A fixed SQL predicate plus a separately bound value; this is not an ORM or query builder. */
final class TenantSqlScope
{
    private const PLACEHOLDER = ':__gt_tenant_scope';

    private function __construct(
        private readonly TenantColumn $column,
        private readonly string $tenantIdValue,
    ) {
    }

    public static function forContext(TenantContext $context, TenantColumn $column): self
    {
        return new self($column, $context->tenantId()->value());
    }

    /** Only the enum's fixed identifier is interpolated; tenant values remain bound parameters. */
    public function predicate(): string
    {
        return $this->column->value . ' = ' . self::PLACEHOLDER;
    }

    /** @return array{':__gt_tenant_scope': string} */
    public function bindings(): array
    {
        return [self::PLACEHOLDER => $this->tenantIdValue];
    }

    public function column(): TenantColumn
    {
        return $this->column;
    }
}
