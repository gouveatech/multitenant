<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

enum TenantIdType: string
{
    case INTEGER = 'integer';
    case TEXT = 'text';
}
