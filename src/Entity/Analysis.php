<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'analysis')]
class Analysis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: HousingCase::class)]
        #[ORM\JoinColumn(nullable: false)]
        private HousingCase $housingCase,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $modelVersion = null,
        #[ORM\Column(type: 'text', nullable: true)]
        private ?string $summary = null,
        #[ORM\Column(length: 50, nullable: true)]
        private ?string $status = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHousingCase(): HousingCase
    {
        return $this->housingCase;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getModelVersion(): ?string
    {
        return $this->modelVersion;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }
}
