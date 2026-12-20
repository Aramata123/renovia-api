<?php

declare(strict_types=1);

namespace App\Message;

final readonly class QueueProbe
{
    public function __construct(public string $id) {}
}
