<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use App\Http\ApiInput;
use App\Service\AccountService;

final class AuthController extends AbstractController
{
    #[Route('/api/v1/auth/login', name: 'api_login', methods: ['POST'])]
    public function login(): never
    {
        throw new \LogicException('The security firewall handles JSON login.');
    }

    #[Route('/api/v1/me', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(['id' => $user->getId(), 'email' => $user->getEmail(), 'roles' => $user->getRoles(), 'agencyId' => $user->getAgency()?->getId()]);
    }
}
