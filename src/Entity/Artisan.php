<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'artisan')]

class Artisan
{
    use Coordinates;
    public function updateProfile(string $name, ?string $trade, bool $available): void { $this->name = $name; $this->trade = $trade; $this->available = $available; }
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\OneToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false, unique: true)]
        private User $user,
        #[ORM\Column(length: 255, nullable: false)]
        private string $name,
        #[ORM\ManyToOne(targetEntity: Agency::class)]
        #[ORM\JoinColumn(nullable: true)]
        private ?Agency $createdByAgency = null,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $trade = null,
        #[ORM\Column(length: 30, nullable: true)]
        private ?string $phone = null,
        #[ORM\Column(length: 512, nullable: true)]
        private ?string $website = null,
        #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
        private ?string $hourlyRate = null,
        #[ORM\Column(nullable: true)]
        private ?bool $available = null,
    ) {
        if (!in_array(
            \App\Enum\UserRole::ARTISAN->value,
            $user->getRoles(),
            true,
        )) {
            throw new \DomainException('Le profil artisan exige un compte de rôle artisan.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCreatedByAgency(): ?Agency
    {
        return $this->createdByAgency;
    }

    public function getTrade(): ?string
    {
        return $this->trade;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function getHourlyRate(): ?string
    {
        return $this->hourlyRate;
    }

    public function getAvailable(): ?bool
    {
        return $this->available;
    }

    public function isSelfRegistered(): bool
    {
        return $this->createdByAgency === null;
    }

}
