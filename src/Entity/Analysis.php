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
    #[ORM\Column(length: 255, nullable: true)] private ?string $remoteJobId = null;
    #[ORM\Column(length: 255, nullable: true)] private ?string $lastError = null;
    public function getRemoteJobId(): ?string { return $this->remoteJobId; }
    public function getLastError(): ?string { return $this->lastError; }
    public function start(): void { $this->status = 'running'; }
    public function markPending(): void { $this->status = 'pending'; }
    public function rememberRemoteJob(string $id): void { $this->remoteJobId = $id; }
    public function complete(string $summary): void { $this->summary = $summary; $this->status = 'completed'; $this->lastError = null; }
    public function fail(string $error): void { $this->status = 'failed'; $this->lastError = mb_substr($error, 0, 255); }
    public function rememberModelVersion(string $version): void { $this->modelVersion = $version; }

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
