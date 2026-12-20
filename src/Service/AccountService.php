<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{Agency, Artisan, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountService
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
    }

    public function registerAgency(string $name, string $email, string $password): User
    {
        return $this->em->wrapInTransaction(function () use ($name, $email, $password): User {
            $agency = new Agency($name);
            $this->em->persist($agency);
            return $this->createUser($agency, $email, $password, ['ROLE_AGENCY_ADMIN']);
        });
    }

    public function registerArtisan(string $name, string $email, string $password): User
    {
        return $this->em->wrapInTransaction(function () use ($name, $email, $password): User {
            $user = $this->createUser(null, $email, $password, ['ROLE_ARTISAN']);
            $this->em->persist(new Artisan($user, $name));
            return $user;
        });
    }

    public function createUser(?Agency $agency, string $email, string $password, array $roles): User
    {
        $email = mb_strtolower(trim($email));
        $prototype = new User($agency, $email, '', $roles);
        $user = new User($agency, $email, $this->hasher->hashPassword($prototype, $password), $roles);
        $this->em->persist($user);
        return $user;
    }
}
