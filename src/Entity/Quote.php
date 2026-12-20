<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'repair_quote')]

class Quote implements \App\Workflow\WorkflowSubject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: \App\Enum\DecisionStatus::class)]
    private \App\Enum\DecisionStatus $status = \App\Enum\DecisionStatus::PENDING;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: RequestRecipient::class)]
        #[ORM\JoinColumn(nullable: false)]
        private RequestRecipient $recipient,
        #[ORM\Column(length: 3, nullable: false)]
        private string $currency,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
    ) {
        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new \InvalidArgumentException('La devise exige un code de trois lettres majuscules.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRecipient(): RequestRecipient
    {
        return $this->recipient;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStatus(): \App\Enum\DecisionStatus
    {
        return $this->status;
    }
    public function getAgency(): Agency { return $this->recipient->getAgency(); }
    public function getWorkflowState(): string { return $this->status->value; }
    public function setWorkflowState(string $state): void { $this->status = \App\Enum\DecisionStatus::from($state); }

}
