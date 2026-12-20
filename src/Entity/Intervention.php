<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'intervention')]

class Intervention implements \App\Workflow\WorkflowSubject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: \App\Enum\InterventionStatus::class)]
    private \App\Enum\InterventionStatus $status = \App\Enum\InterventionStatus::IN_PROGRESS;

    public function __construct(
        #[ORM\OneToOne(targetEntity: Quote::class)]
        #[ORM\JoinColumn(nullable: false, unique: true)]
        private Quote $quote,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
    ) {

    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuote(): Quote
    {
        return $this->quote;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStatus(): \App\Enum\InterventionStatus
    {
        return $this->status;
    }
    public function getAgency(): Agency { return $this->quote->getAgency(); }
    public function getWorkflowState(): string { return $this->status->value; }
    public function setWorkflowState(string $state): void { $this->status = \App\Enum\InterventionStatus::from($state); }

}
