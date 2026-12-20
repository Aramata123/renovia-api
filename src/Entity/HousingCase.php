<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'housing_case')]
#[ORM\UniqueConstraint(name: 'uniq_active_case_per_housing', columns: ['active_housing_id'])]
class HousingCase
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    // MySQL permits multiple NULLs in a unique index: historical cases stay unrestricted.
    #[ORM\Column(nullable: true, insertable: false, updatable: false, generated: 'ALWAYS', columnDefinition: 'INT GENERATED ALWAYS AS (CASE WHEN closed_at IS NULL THEN housing_id ELSE NULL END) STORED')]
    private ?int $activeHousingId = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Housing::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Housing $housing,
        #[ORM\Column(length: 255)]
        private string $title,
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false)]
        private User $createdBy,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
        #[ORM\Column(type: 'text', nullable: true)]
        private ?string $comment = null,
    ) {
        if ($createdBy->getAgency() !== $housing->getAgency()) {
            throw new \DomainException('Le créateur du dossier doit appartenir à son agence.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHousing(): Housing
    {
        return $this->housing;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function updateDetails(string $title, ?string $comment): void
    {
        $this->title = $title;
        $this->comment = $comment;
    }

    public function close(\DateTimeImmutable $closedAt): void
    {
        if ($closedAt < $this->createdAt || $this->closedAt !== null) {
            throw new \DomainException('Date de clôture invalide ou dossier déjà clôturé.');
        }
        $this->closedAt = $closedAt;
    }
}
