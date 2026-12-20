<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'anomaly')]
class Anomaly
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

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
}
