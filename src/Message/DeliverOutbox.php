<?php

declare(strict_types=1);

namespace App\Message;

final readonly class DeliverOutbox
{
    public function __construct(public int $id) {}
}
