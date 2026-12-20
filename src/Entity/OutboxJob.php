<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(name: 'idx_outbox_dispatch', columns: ['dispatched_at', 'due_at'])]
class OutboxJob
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $dispatchedAt = null;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)] private ?\DateTimeImmutable $deliveredAt = null;
    public function __construct(
        #[ORM\Column(length: 60)] private string $kind,
        #[ORM\Column(type: 'json')] private array $payload,
        #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $dueAt = new \DateTimeImmutable(),
    ) {}
    public function getId(): ?int { return $this->id; }
    public function getKind(): string { return $this->kind; }
    public function getPayload(): array { return $this->payload; }
    public function isDelivered(): bool { return $this->deliveredAt !== null; }
    public function markDispatched(): void { $this->dispatchedAt = new \DateTimeImmutable(); }
    public function markDelivered(): void { $this->deliveredAt = new \DateTimeImmutable(); }
}
