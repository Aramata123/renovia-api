<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{Agency, AgencyArtisan, Artisan, Invitation, User};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpKernel\Exception\{ConflictHttpException, GoneHttpException};

final class InvitationService
{
    public function __construct(private EntityManagerInterface $em, private AccountService $accounts, private MailerInterface $mailer, #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%env(MAILER_FROM)%')] private string $from) {}

    public function invite(Agency $agency, string $email, string $role): Invitation
    {
        $token = bin2hex(random_bytes(32));
        $invitation = new Invitation($agency, mb_strtolower(trim($email)), $role, hash('sha256', $token), new \DateTimeImmutable('+24 hours'));
        return $this->em->wrapInTransaction(function () use ($invitation, $token): Invitation {
            $this->em->persist($invitation);
            $this->em->flush();
            // Text only; the frontend constructs its acceptance screen from this token.
            $this->mailer->send((new Email())->from($this->from)->to($invitation->getEmail())->subject('Invitation Renovia')->text("Une agence vous invite sur Renovia. Code à usage unique (24 heures) :\n".$token));
            return $invitation;
        });
    }

    public function accept(string $token, ?string $password, ?User $authenticated): User
    {
        $filters = $this->em->getFilters();
        $scoped = $filters->isEnabled('agency');
        if ($scoped) { $filters->suspend('agency'); }
        try {
            return $this->em->wrapInTransaction(function () use ($token, $password, $authenticated): User {
            $invitation = $this->em->getRepository(Invitation::class)->findOneBy(['tokenHash' => hash('sha256', $token)]);
            if ($invitation === null) { throw new GoneHttpException('Invitation invalide.'); }
            $this->em->lock($invitation, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($invitation);
            if (!$invitation->isUsable()) { throw new GoneHttpException('Invitation expirée ou utilisée.'); }
            $existing = $this->em->getRepository(User::class)->findOneBy(['email' => $invitation->getEmail()]);
            if ($existing !== null) {
                if ($authenticated?->getId() !== $existing->getId() || $invitation->getRole() !== 'ROLE_ARTISAN' || !in_array('ROLE_ARTISAN', $existing->getRoles(), true)) {
                    throw new ConflictHttpException('Connectez-vous avec le compte artisan invité.');
                }
                $user = $existing;
            } else {
                if ($password === null) { throw new ConflictHttpException('Un mot de passe est nécessaire pour le nouveau compte.'); }
                $user = $this->accounts->createUser($invitation->getRole() === 'ROLE_AGENT' ? $invitation->getAgency() : null, $invitation->getEmail(), $password, [$invitation->getRole()]);
            }
            if ($invitation->getRole() === 'ROLE_ARTISAN') {
                $artisan = $this->em->getRepository(Artisan::class)->findOneBy(['user' => $user]);
                if ($artisan === null) {
                    $artisan = new Artisan($user, 'Profil à compléter', $invitation->getAgency());
                    $this->em->persist($artisan);
                }
                if ($this->em->getRepository(AgencyArtisan::class)->findOneBy(['agency' => $invitation->getAgency(), 'artisan' => $artisan]) === null) {
                    $this->em->persist(new AgencyArtisan($invitation->getAgency(), $artisan, true));
                }
            }
            $invitation->accept();
            return $user;
        });
        } finally {
            if ($scoped) { $filters->restore('agency'); }
        }
    }
}
