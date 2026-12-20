<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'request_recipient')]
#[ORM\UniqueConstraint(name: 'uniq_request_artisan', columns: ['request_id', 'artisan_id'])]
#[ORM\UniqueConstraint(name: 'uniq_accepted_recipient_per_request', columns: ['accepted_request_id'])]
class RequestRecipient implements \App\Workflow\WorkflowSubject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // At most one recipient may accept the same repair offer, including concurrent writes.
    #[ORM\Column(nullable: true, insertable: false, updatable: false, generated: 'ALWAYS', columnDefinition: "INT GENERATED ALWAYS AS (CASE WHEN status = 'accepted' THEN request_id ELSE NULL END) STORED")]
    private ?int $acceptedRequestId = null;

    #[ORM\Column(enumType: \App\Enum\DecisionStatus::class)]
    private \App\Enum\DecisionStatus $status = \App\Enum\DecisionStatus::PENDING;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: RepairRequest::class)]
        #[ORM\JoinColumn(nullable: false)]
        private RepairRequest $request,
        #[ORM\ManyToOne(targetEntity: Artisan::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Artisan $artisan,
    ) {

    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRequest(): RepairRequest
    {
        return $this->request;
    }

    public function getArtisan(): Artisan
    {
        return $this->artisan;
    }

    public function getStatus(): \App\Enum\DecisionStatus
    {
        return $this->status;
    }
    public function getAgency(): Agency { return $this->request->getAgency(); }
    public function getWorkflowState(): string { return $this->status->value; }
    public function setWorkflowState(string $state): void { $this->status = \App\Enum\DecisionStatus::from($state); }

}
