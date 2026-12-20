<?php

declare(strict_types=1);

namespace App\Enum;

enum DecisionStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case REFUSED = 'refused';
}
