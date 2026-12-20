<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'housing')]
#[ORM\UniqueConstraint(name: 'uniq_housing_agency_reference', columns: ['agency_id', 'reference'])]
class Housing
{
    use Coordinates;
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Agency::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Agency $agency,
        #[ORM\Column(length: 100)]
        private string $reference,
        #[ORM\Column(length: 512, nullable: true)]
        private ?string $address = null,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $type = null,
        #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
        private ?string $surfaceM2 = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getAgency(): Agency
    {
        return $this->agency;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getSurfaceM2(): ?string
    {
        return $this->surfaceM2;
    }

    public function updateDetails(string $reference, ?string $address, ?string $type, ?string $surfaceM2): void
    {
        $this->reference = $reference;
        $this->address = $address;
        $this->type = $type;
        $this->surfaceM2 = $surfaceM2;
    }
}
