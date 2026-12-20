<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'anomaly')]
class Anomaly implements \App\Workflow\WorkflowSubject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: \App\Enum\DecisionStatus::class, options: ['default' => 'pending'])]
    private \App\Enum\DecisionStatus $validationStatus = \App\Enum\DecisionStatus::PENDING;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Analysis::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Analysis $analysis,
        #[ORM\Column(type: 'text')]
        private string $description,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAnalysis(): Analysis
    {
        return $this->analysis;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getAgency(): Agency { return $this->analysis->getHousingCase()->getHousing()->getAgency(); }
    public function getWorkflowState(): string { return $this->validationStatus->value; }
    public function setWorkflowState(string $state): void { $this->validationStatus = \App\Enum\DecisionStatus::from($state); }
    public function updateDescription(string $description): void { $this->description = $description; }
}
