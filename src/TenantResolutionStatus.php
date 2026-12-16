<?php

declare(strict_types=1);

namespace GouveaTech\Multitenant;

enum TenantResolutionStatus: string
{
    case RESOLVED = 'resolved';
    case NOT_APPLICABLE = 'not_applicable';
    case NOT_FOUND = 'not_found';
    case REJECTED = 'rejected';
    case AMBIGUOUS = 'ambiguous';
}
