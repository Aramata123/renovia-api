<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Http\ApiInput;
use App\Service\AccountService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class AccountController extends AbstractController
{
    #[Route('/api/v1/agencies/register', name: 'api_agency_register', methods: ['POST'])]
    #[Route('/api/v1/artisans/register', name: 'api_artisan_register', methods: ['POST'])]
    public function register(Request $request, ApiInput $input, AccountService $accounts): JsonResponse
    {
        $data = $input->read($request, [
            'name' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 255)],
            'email' => [new Assert\Type('string'), new Assert\Email(), new Assert\NotBlank(), new Assert\Length(max: 180)],
            'password' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(min: 12, max: 72)],
        ]);
        $user = $request->attributes->get('_route') === 'api_agency_register'
            ? $accounts->registerAgency(trim($data['name']), $data['email'], $data['password'])
            : $accounts->registerArtisan(trim($data['name']), $data['email'], $data['password']);
        return $this->json(['id' => $user->getId(), 'agencyId' => $user->getAgency()?->getId(), 'email' => $user->getEmail()], 201);
    }

    #[Route('/api/v1/users', name: 'api_users', methods: ['GET'])]
    public function users(#[CurrentUser] User $user, EntityManagerInterface $em): JsonResponse
    {
        $agency = $user->getAgency() ?? throw $this->createAccessDeniedException();
        $this->denyAccessUnlessGranted('USER_MANAGE', $agency);
        $users = $em->getRepository(User::class)->findBy(['agency' => $agency], ['id' => 'ASC'], 100);
        return $this->json(['items' => array_map(static fn (User $item) => ['id' => $item->getId(), 'email' => $item->getEmail(), 'roles' => $item->getRoles(), 'active' => $item->isActive()], $users)]);
    }

    #[Route('/api/v1/users/{id}/deactivate', name: 'api_user_deactivate', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deactivate(int $id, #[CurrentUser] User $user, EntityManagerInterface $em): JsonResponse
    {
        $target = $em->find(User::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('USER_MANAGE', $target);
        if ($target->getId() === $user->getId()) {
            return $this->json(['error' => 'La désactivation de son propre compte est interdite.'], 409);
        }
        $target->deactivate();
        $em->flush();
        return $this->json(['id' => $id, 'active' => false]);
    }
}
