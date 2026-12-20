<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{AgencyArtisan, Artisan, Housing, HousingCase, InterventionZone, User};
use App\Http\ApiInput;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class ArtisanController extends AbstractController
{
    #[Route('/api/v1/cases/{id}/artisan-candidates', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function candidates(int $id, EntityManagerInterface $em, \App\Service\ArtisanSelection $selection): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException(); $this->denyAccessUnlessGranted('AGENCY_VIEW', $case);
        return $this->json(['items' => array_map(static fn (Artisan $a) => ['id' => $a->getId(), 'name' => $a->getName(), 'trade' => $a->getTrade(), 'available' => $a->getAvailable()], $selection->select($case->getHousing()))]);
    }

    #[Route('/api/v1/agency/artisans/{id}/approval', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function approval(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $agency = $user->getAgency() ?? throw $this->createAccessDeniedException(); $this->denyAccessUnlessGranted('USER_MANAGE', $agency);
        $link = $em->getRepository(AgencyArtisan::class)->findOneBy(['agency' => $agency, 'artisan' => $id]) ?? throw $this->createNotFoundException();
        $data = $input->read($request, ['approved' => new Assert\Type('bool')]); $link->setApproved($data['approved']); $em->flush();
        return $this->json(['artisanId' => $id, 'approved' => $link->getApproved()]);
    }

    #[Route('/api/v1/artisans/me/zones', methods: ['POST'])]
    public function addZone(Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ARTISAN'); $artisan = $em->getRepository(Artisan::class)->findOneBy(['user' => $user]) ?? throw $this->createNotFoundException();
        $data = $input->read($request, ['label' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 255)], 'city' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 150)], 'postalCode' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 20)], 'region' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 150)]]);
        $zone = new InterventionZone($artisan, $data['label'], $data['city'], $data['postalCode'], $data['region']); $em->persist($zone); $em->flush();
        return $this->json(['id' => $zone->getId(), 'label' => $zone->getLabel(), 'city' => $zone->getCity(), 'postalCode' => $zone->getPostalCode(), 'region' => $zone->getRegion()], 201);
    }

    #[Route('/api/v1/artisans/me/zones', methods: ['GET'])]
    public function zones(#[CurrentUser] User $user, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ARTISAN'); $artisan = $em->getRepository(Artisan::class)->findOneBy(['user' => $user]) ?? throw $this->createNotFoundException();
        return $this->json(['items' => array_map(static fn (InterventionZone $z) => ['id' => $z->getId(), 'label' => $z->getLabel(), 'city' => $z->getCity(), 'postalCode' => $z->getPostalCode(), 'region' => $z->getRegion()], $em->getRepository(InterventionZone::class)->findBy(['artisan' => $artisan], ['id' => 'ASC'], 100))]);
    }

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
