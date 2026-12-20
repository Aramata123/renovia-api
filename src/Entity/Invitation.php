<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Invitation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $acceptedAt = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] private Agency $agency,
        #[ORM\Column(length: 180)] private string $email,
        #[ORM\Column(length: 30)] private string $role,
        #[ORM\Column(length: 64, unique: true)] private string $tokenHash,
        #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $expiresAt,
    ) {
        if (!in_array($role, ['ROLE_AGENT', 'ROLE_ARTISAN'], true)) {
            throw new \InvalidArgumentException('Rôle d’invitation invalide.');
        }
    }

    public function getId(): ?int { return $this->id; }
    public function getAgency(): Agency { return $this->agency; }
    public function getEmail(): string { return $this->email; }
    public function getRole(): string { return $this->role; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function isUsable(): bool { return $this->acceptedAt === null && $this->expiresAt > new \DateTimeImmutable(); }
    public function accept(): void
    {
        if (!$this->isUsable()) { throw new \DomainException('Invitation expirée ou déjà utilisée.'); }
        $this->acceptedAt = new \DateTimeImmutable();
    }
}
