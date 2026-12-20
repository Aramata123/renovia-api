<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'agency_artisan')]
#[ORM\UniqueConstraint(name: 'uniq_agency_artisan', columns: ['agency_id', 'artisan_id'])]
class AgencyArtisan
{
    public function setApproved(bool $approved): void { $this->approved = $approved; }
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Agency::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Agency $agency,
        #[ORM\ManyToOne(targetEntity: Artisan::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Artisan $artisan,
        #[ORM\Column]
        private bool $approved = false,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $addedAt = new \DateTimeImmutable(),
    ) {

    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgency(): Agency
    {
        return $this->agency;
    }

    public function getArtisan(): Artisan
    {
        return $this->artisan;
    }

    public function getApproved(): bool
    {
        return $this->approved;
    }

    public function getAddedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }

}
