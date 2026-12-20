<?php

declare(strict_types=1);

namespace App\Enum;

enum InterventionStatus: string
{
    case IN_PROGRESS = 'in_progress';
    case NEEDS_REVIEW = 'needs_review';
    case COMPLETED = 'completed';
}
