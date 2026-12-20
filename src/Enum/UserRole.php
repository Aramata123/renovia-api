<?php

declare(strict_types=1);

namespace App\Enum;

enum UserRole: string
{
    case AGENCY_ADMIN = 'ROLE_AGENCY_ADMIN';
    case AGENT = 'ROLE_AGENT';
    case ARTISAN = 'ROLE_ARTISAN';
}
