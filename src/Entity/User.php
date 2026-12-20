<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\UserRole;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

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

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function eraseCredentials(): void
    {
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function deactivate(): void
    {
        $this->active = false;
    }
}
