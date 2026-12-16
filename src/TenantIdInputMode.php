<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

/** Explicit parsing mode for identifiers that arrive as strings from HTTP inputs. */
enum TenantIdInputMode: string
{
    case TEXT = 'text';
    case NUMERIC = 'numeric';

    public function parse(string $value): TenantId
    {
        return match ($this) {
            self::TEXT => TenantId::fromText($value),
            self::NUMERIC => TenantId::fromNumericString($value),
        };
    }
}
