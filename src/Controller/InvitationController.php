<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Http\ApiInput;
use App\Service\InvitationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class InvitationController extends AbstractController
{
    #[Route('/api/v1/invitations', methods: ['POST'])]
    public function invite(Request $request, #[CurrentUser] User $user, ApiInput $input, InvitationService $service): JsonResponse
    {
        $agency = $user->getAgency() ?? throw $this->createAccessDeniedException();
        $this->denyAccessUnlessGranted('USER_MANAGE', $agency);
        $data = $input->read($request, ['email' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)], 'role' => new Assert\Choice(choices: ['ROLE_AGENT', 'ROLE_ARTISAN'])]);
        $invitation = $service->invite($agency, $data['email'], $data['role']);
        return $this->json(['id' => $invitation->getId(), 'expiresAt' => $invitation->getExpiresAt()->format(DATE_ATOM)], 201);
    }

    #[Route('/api/v1/invitations/accept', methods: ['POST'])]
    public function accept(Request $request, #[CurrentUser] ?User $user, ApiInput $input, InvitationService $service): JsonResponse
    {
        $data = $input->read($request, ['token' => [new Assert\Type('string'), new Assert\Regex('/^[a-f0-9]{64}$/D')], 'password' => new Assert\Optional([new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(min: 12, max: 72)])]);
        $account = $service->accept($data['token'], $data['password'] ?? null, $user);
        return $this->json(['id' => $account->getId(), 'email' => $account->getEmail()]);
    }
}
