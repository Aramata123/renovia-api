<?php

declare(strict_types=1);

namespace App\Enum;

enum DocumentKind: string
{
    case PHOTO = 'photo';
    case INVENTORY = 'inventory';
}
