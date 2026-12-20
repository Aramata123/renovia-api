<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{OutboxJob, User};
use Doctrine\ORM\EntityManagerInterface;

final class NotificationService
{
    public function __construct(private EntityManagerInterface $em) {}
    public function queue(string $kind, User $recipient, array $context): void
    {
        if (!in_array($kind, ['new_request', 'quote_received', 'quote_accepted', 'quote_refused'], true)) { throw new \InvalidArgumentException('Notification inconnue.'); }
        $this->em->persist(new OutboxJob('email.'.$kind, ['recipient' => $recipient->getEmail(), 'context' => $context]));
    }
}
