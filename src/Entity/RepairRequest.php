<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'repair_request')]

class RepairRequest implements \App\Workflow\WorkflowSubject
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: \App\Enum\DecisionStatus::class)]
    private \App\Enum\DecisionStatus $status = \App\Enum\DecisionStatus::PENDING;

    #[ORM\ManyToMany(targetEntity: Anomaly::class)]
    private \Doctrine\Common\Collections\Collection $anomalies;

    #[ORM\ManyToOne(targetEntity: Artisan::class)]
    private ?Artisan $acceptedArtisan = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: HousingCase::class)]
        #[ORM\JoinColumn(nullable: false)]
        private HousingCase $housingCase,
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false)]
        private User $createdBy,
        #[ORM\Column(type: 'text')]
        private string $description,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
    ) {
        if ($createdBy->getAgency() !== $housingCase->getHousing()->getAgency()) {
            throw new \DomainException('Une demande doit être créée par son agence.');
        }
        $this->anomalies = new \Doctrine\Common\Collections\ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHousingCase(): HousingCase
    {
        return $this->housingCase;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStatus(): \App\Enum\DecisionStatus
    {
        return $this->status;
    }

    /** @return list<Anomaly> */
    public function getAnomalies(): array
    {
        return array_values($this->anomalies->toArray());
    }

    public function addAnomaly(Anomaly $anomaly): void
    {
        if ($anomaly->getAnalysis()->getHousingCase() !== $this->housingCase) {
            throw new \DomainException('Une anomalie doit appartenir au dossier de la demande.');
        }
        if (!$this->anomalies->contains($anomaly)) {
            $this->anomalies->add($anomaly);
        }
    }

    public function getAcceptedArtisan(): ?Artisan
    {
        return $this->acceptedArtisan;
    }
    public function getAgency(): Agency { return $this->housingCase->getHousing()->getAgency(); }
    public function getWorkflowState(): string { return $this->status->value; }
    public function setWorkflowState(string $state): void { $this->status = \App\Enum\DecisionStatus::from($state); }
    public function assignAcceptedArtisan(Artisan $artisan): void
    {
        if ($this->status !== \App\Enum\DecisionStatus::ACCEPTED || $this->acceptedArtisan !== null) { throw new \DomainException('Demande déjà attribuée ou non acceptée.'); }
        $this->acceptedArtisan = $artisan;
    }
}
