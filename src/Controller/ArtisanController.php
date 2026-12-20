<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Artisan, Housing, User};
use App\Http\ApiInput;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class ArtisanController extends AbstractController
{
    #[Route('/api/v1/artisans/me', methods: ['PATCH'])]
    public function profile(Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ARTISAN');
        $artisan = $em->getRepository(Artisan::class)->findOneBy(['user' => $user]) ?? throw $this->createNotFoundException();
        $data = $input->read($request, ['name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 255)], 'trade' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 100)], 'available' => new Assert\Type('bool'), 'latitude' => [new Assert\Type('string'), new Assert\Regex('/^-?\d{1,2}(?:\.\d{1,7})?$/D'), new Assert\Range(min: -90, max: 90)], 'longitude' => [new Assert\Type('string'), new Assert\Regex('/^-?\d{1,3}(?:\.\d{1,7})?$/D'), new Assert\Range(min: -180, max: 180)]]);
        $artisan->updateProfile($data['name'], $data['trade'], $data['available']); $artisan->setCoordinates($data['latitude'], $data['longitude']); $em->flush();
        return $this->json(['id' => $artisan->getId(), 'name' => $artisan->getName(), 'available' => $artisan->getAvailable()]);
    }

    #[Route('/api/v1/housing/{id}/coordinates', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function location(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $housing = $em->find(Housing::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $housing);
        $data = $input->read($request, ['latitude' => [new Assert\Type('string'), new Assert\Regex('/^-?\d{1,2}(?:\.\d{1,7})?$/D'), new Assert\Range(min: -90, max: 90)], 'longitude' => [new Assert\Type('string'), new Assert\Regex('/^-?\d{1,3}(?:\.\d{1,7})?$/D'), new Assert\Range(min: -180, max: 180)]]);
        $housing->setCoordinates($data['latitude'], $data['longitude']); $em->flush();
        return $this->json(['id' => $id, 'latitude' => $housing->getLatitude(), 'longitude' => $housing->getLongitude()]);
    }
}
