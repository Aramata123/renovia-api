<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'source_document')]
class Document
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: HousingCase::class)]
        #[ORM\JoinColumn(nullable: false)]
        private HousingCase $housingCase,
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false)]
        private User $uploadedBy,
        #[ORM\Column(enumType: \App\Enum\DocumentKind::class)]
        private \App\Enum\DocumentKind $kind,
        #[ORM\Column(length: 255)]
        private string $originalName,
        #[ORM\Column(length: 512, unique: true)]
        private string $storageKey,
        #[ORM\Column(length: 127)]
        private string $mimeType,
        #[ORM\Column]
        private int $sizeBytes,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $uploadedAt = new \DateTimeImmutable(),
    ) {
        if ($housingCase->getHousing()->getAgency() !== $uploadedBy->getAgency()) {
            throw new \DomainException('Le dossier et son importateur doivent appartenir à la même agence.');
        }
        if ($sizeBytes < 0) {
            throw new \InvalidArgumentException('La taille du fichier doit être positive ou nulle.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHousingCase(): HousingCase
    {
        return $this->housingCase;
    }

    public function getUploadedBy(): User
    {
        return $this->uploadedBy;
    }

    public function getKind(): \App\Enum\DocumentKind
    {
        return $this->kind;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function getStorageKey(): string
    {
        return $this->storageKey;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getSizeBytes(): int
    {
        return $this->sizeBytes;
    }

    public function getUploadedAt(): \DateTimeImmutable
    {
        return $this->uploadedAt;
    }
}
