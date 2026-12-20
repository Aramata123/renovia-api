<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'intervention_zone')]

class InterventionZone
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Artisan::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Artisan $artisan,
        #[ORM\Column(length: 255, nullable: false)]
        private string $label,
        #[ORM\Column(length: 150, nullable: false)]
        private string $city,
        #[ORM\Column(length: 20, nullable: false)]
        private string $postalCode,
        #[ORM\Column(length: 150, nullable: false)]
        private string $region,
    ) {

    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArtisan(): Artisan
    {
        return $this->artisan;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function getRegion(): string
    {
        return $this->region;
    }

}
