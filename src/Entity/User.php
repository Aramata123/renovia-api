<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\UserRole;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Agency::class)]
        #[ORM\JoinColumn(nullable: true)]
        private ?Agency $agency,
        #[ORM\Column(length: 180, unique: true)]
        private string $email,
        #[ORM\Column(length: 255)]
        private string $passwordHash,
        #[ORM\Column(type: 'json')]
        private array $roles = ['ROLE_AGENT'],
    ) {
        foreach ($roles as $role) {
            if (!is_string($role) || UserRole::tryFrom($role) === null) {
                throw new \InvalidArgumentException('Rôle inconnu.');
            }
        }
        if ($roles === [] || ($agency === null && $roles !== [UserRole::ARTISAN->value])) {
            throw new \InvalidArgumentException('Seul un compte artisan peut être indépendant d’une agence.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgency(): ?Agency
    {
        return $this->agency;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }
}
