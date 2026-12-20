<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Housing, HousingCase, User};
use App\Http\ApiInput;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class HousingController extends AbstractController
{
    #[Route('/api/v1/housing', name: 'api_housing_create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $agency = $user->getAgency() ?? throw $this->createAccessDeniedException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $agency);
        $data = $input->read($request, [
            'reference' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 100)],
            'address' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 512)]),
            'type' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 100)]),
            'surfaceM2' => new Assert\Optional([new Assert\Type('string'), new Assert\Regex('/^\d{1,8}(?:\.\d{1,2})?$/D')]),
        ]);
        $housing = new Housing($agency, $data['reference'], $data['address'] ?? null, $data['type'] ?? null, $data['surfaceM2'] ?? null);
        $em->persist($housing);
        $em->flush();
        return $this->json($this->view($housing), 201);
    }

    #[Route('/api/v1/housing', name: 'api_housing_list', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $agency = $user->getAgency() ?? throw $this->createAccessDeniedException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $agency);
        $page = $input->page($request);
        $items = $em->getRepository(Housing::class)->findBy(['agency' => $agency], ['id' => 'DESC'], 20, ($page - 1) * 20);
        return $this->json(['items' => array_map($this->view(...), $items), 'page' => $page, 'pageSize' => 20]);
    }

    #[Route('/api/v1/housing/{id}', name: 'api_housing_detail', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detail(int $id, EntityManagerInterface $em): JsonResponse
    {
        $housing = $em->find(Housing::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $housing);
        return $this->json($this->view($housing));
    }

    #[Route('/api/v1/housing/{id}/cases', name: 'api_case_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function createCase(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $housing = $em->find(Housing::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $housing);
        $data = $input->read($request, ['title' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 255)]]);
        $case = new HousingCase($housing, $data['title'], $user);
        $em->persist($case);
        $em->flush();
        return $this->json(['id' => $case->getId(), 'housingId' => $id, 'title' => $case->getTitle(), 'createdAt' => $case->getCreatedAt()->format(DATE_ATOM)], 201);
    }

    #[Route('/api/v1/housing/{id}/cases', name: 'api_case_list', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function cases(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $housing = $em->find(Housing::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $housing);
        $page = $input->page($request);
        $items = $em->getRepository(HousingCase::class)->findBy(['housing' => $housing], ['id' => 'DESC'], 20, ($page - 1) * 20);
        return $this->json(['items' => array_map(static fn (HousingCase $case) => ['id' => $case->getId(), 'title' => $case->getTitle(), 'createdAt' => $case->getCreatedAt()->format(DATE_ATOM), 'closedAt' => $case->getClosedAt()?->format(DATE_ATOM)], $items), 'page' => $page]);
    }

    #[Route('/api/v1/cases/{id}/close', name: 'api_case_close', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function closeCase(int $id, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $case);
        if ($case->getClosedAt() !== null) {
            return $this->json(['error' => 'Dossier déjà clôturé.'], 409);
        }
        $case->close(new \DateTimeImmutable());
        $em->flush();
        return $this->json(['id' => $id, 'closedAt' => $case->getClosedAt()?->format(DATE_ATOM)]);
    }

    private function view(Housing $housing): array
    {
        return ['id' => $housing->getId(), 'reference' => $housing->getReference(), 'address' => $housing->getAddress(), 'type' => $housing->getType(), 'surfaceM2' => $housing->getSurfaceM2()];
    }

    #[Route('/api/v1/housing/{id}', name: 'api_housing_update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $housing = $em->find(Housing::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $housing);
        $data = $input->read($request, [
            'reference' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 100)],
            'address' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 512)]),
            'type' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 100)]),
            'surfaceM2' => new Assert\Optional([new Assert\Type('string'), new Assert\Regex('/^\d{1,8}(?:\.\d{1,2})?$/D')]),
        ]);
        $housing->updateDetails($data['reference'], $data['address'] ?? null, $data['type'] ?? null, $data['surfaceM2'] ?? null);
        $em->flush();
        return $this->json($this->view($housing));
    }

    #[Route('/api/v1/housing/{id}', name: 'api_housing_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $housing = $em->find(Housing::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $housing);
        $em->remove($housing);
        $em->flush();
        return $this->json(null, 204);
    }

    #[Route('/api/v1/cases/{id}', name: 'api_case_detail', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function caseDetail(int $id, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $case);
        return $this->json(['id' => $id, 'housingId' => $case->getHousing()->getId(), 'title' => $case->getTitle(), 'comment' => $case->getComment(), 'createdAt' => $case->getCreatedAt()->format(DATE_ATOM), 'closedAt' => $case->getClosedAt()?->format(DATE_ATOM)]);
    }

    #[Route('/api/v1/cases/{id}', name: 'api_case_update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function updateCase(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $case);
        $data = $input->read($request, [
            'title' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 255)],
            'comment' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 10000)]),
        ]);
        $case->updateDetails($data['title'], $data['comment'] ?? null);
        $em->flush();
        return $this->json(['id' => $id, 'title' => $case->getTitle(), 'comment' => $case->getComment()]);
    }

    #[Route('/api/v1/cases/{id}', name: 'api_case_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function deleteCase(int $id, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $case);
        $em->remove($case);
        $em->flush();
        return $this->json(null, 204);
    }
}
