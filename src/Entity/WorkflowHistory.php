<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class WorkflowHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Agency $agency,
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private User $actor,
        #[ORM\Column(length: 80)] private string $subjectType,
        #[ORM\Column] private int $subjectId,
        #[ORM\Column(length: 40)] private string $fromState,
        #[ORM\Column(length: 40)] private string $toState,
        #[ORM\Column(length: 40)] private string $transition,
        #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}
    public function getId(): ?int { return $this->id; }
    public function getAgency(): Agency { return $this->agency; }
    public function getSubjectType(): string { return $this->subjectType; }
    public function getSubjectId(): int { return $this->subjectId; }
    public function getFromState(): string { return $this->fromState; }
    public function getToState(): string { return $this->toState; }
    public function getTransition(): string { return $this->transition; }
    public function getOccurredAt(): \DateTimeImmutable { return $this->occurredAt; }
}
