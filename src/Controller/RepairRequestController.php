<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Anomaly, HousingCase, RepairRequest, RequestRecipient, User};
use App\Http\ApiInput;
use App\Security\BusinessAccess;
use App\Service\{ArtisanSelection, RequestDecision, NotificationService};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Exception\{UnprocessableEntityHttpException, ConflictHttpException};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class RepairRequestController extends AbstractController
{
    #[Route('/api/v1/cases/{id}/requests', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function create(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em, ArtisanSelection $selection, NotificationService $notifications): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $case);
        if ($case->getClosedAt() !== null) { throw new ConflictHttpException('Dossier clôturé.'); }
        $data = $input->read($request, ['description' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 10000)], 'anomalyIds' => [new Assert\Type('array'), new Assert\Count(min: 1, max: 100), new Assert\All([new Assert\Type('int'), new Assert\Positive()])], 'artisanIds' => new Assert\Optional([new Assert\Type('array'), new Assert\Count(min: 1, max: 50), new Assert\All([new Assert\Type('int'), new Assert\Positive()])])]);
        $repair = new RepairRequest($case, $user, $data['description']);
        foreach (array_unique($data['anomalyIds']) as $anomalyId) {
            $anomaly = $em->find(Anomaly::class, $anomalyId) ?? throw new UnprocessableEntityHttpException('Anomalie introuvable.');
            if ($anomaly->getAnalysis()->getHousingCase()->getId() !== $id || $anomaly->getWorkflowState() !== 'accepted') { throw new UnprocessableEntityHttpException('Choisir des anomalies confirmées de ce dossier.'); }
            $repair->addAnomaly($anomaly);
        }
        $candidates = $selection->select($case->getHousing());
        $chosen = $data['artisanIds'] ?? array_map(static fn ($a) => $a->getId(), $candidates);
        $allowedIds = array_map(static fn ($a) => $a->getId(), $candidates);
        if ($chosen === [] || array_diff($chosen, $allowedIds) !== []) { throw new UnprocessableEntityHttpException('Aucun artisan disponible ou sélection incompatible avec la priorité aux partenaires.'); }
        $em->wrapInTransaction(function () use ($em, $repair, $candidates, $chosen, $notifications): void {
            $em->persist($repair);
            $em->flush();
            foreach ($candidates as $artisan) { if (in_array($artisan->getId(), $chosen, true)) {
                $em->persist(new RequestRecipient($repair, $artisan));
                $notifications->queue('new_request', $artisan->getUser(), ['reference' => $repair->getId()]);
            } }
        });
        return $this->json($this->view($repair), 201);
    }

    #[Route('/api/v1/requests', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] User $user, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        if ($user->getAgency() === null) { throw $this->createAccessDeniedException(); }
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $user->getAgency());
        $page = $input->page($request);
        return $this->json(['items' => array_map($this->view(...), $em->getRepository(RepairRequest::class)->findBy([], ['id' => 'DESC'], 20, ($page - 1) * 20)), 'page' => $page]);
    }

    #[Route('/api/v1/requests/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detail(int $id, #[CurrentUser] User $user, BusinessAccess $access): JsonResponse
    {
        return $access->run(RepairRequest::class, $id, $user, fn (RepairRequest $repair) => $this->json($this->view($repair)));
    }

    #[Route('/api/v1/recipients', methods: ['GET'])]
    public function inbox(Request $request, #[CurrentUser] User $user, EntityManagerInterface $em, BusinessAccess $access, ApiInput $input): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ARTISAN');
        $offset = ($input->page($request) - 1) * 20;
        $rows = $em->getConnection()->fetchFirstColumn("SELECT rr.id FROM request_recipient rr JOIN artisan a ON a.id=rr.artisan_id JOIN repair_request r ON r.id=rr.request_id WHERE a.user_id=? AND (r.status='pending' OR rr.status='accepted') ORDER BY rr.id DESC LIMIT 20 OFFSET ".$offset, [$user->getId()]);
        $items = [];
        foreach ($rows as $id) { $items[] = $access->run(RequestRecipient::class, (int) $id, $user, static fn (RequestRecipient $r) => ['id' => $r->getId(), 'requestId' => $r->getRequest()->getId(), 'status' => $r->getWorkflowState(), 'requestStatus' => $r->getRequest()->getWorkflowState(), 'description' => $r->getRequest()->getDescription(), 'address' => $r->getRequest()->getHousingCase()->getHousing()->getAddress()]); }
        return $this->json(['items' => $items]);
    }

    #[Route('/api/v1/recipients/{id}/decision', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function decision(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, BusinessAccess $access, RequestDecision $decisions): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ARTISAN');
        $data = $input->read($request, ['decision' => new Assert\Choice(choices: ['accept', 'refuse'])]);
        return $access->run(RequestRecipient::class, $id, $user, function (RequestRecipient $recipient) use ($decisions, $data, $user): JsonResponse {
            $decisions->decide($recipient, $data['decision'], $user);
            return $this->json(['id' => $recipient->getId(), 'status' => $recipient->getWorkflowState(), 'requestStatus' => $recipient->getRequest()->getWorkflowState()]);
        });
    }

    private function view(RepairRequest $repair): array
    {
        return ['id' => $repair->getId(), 'caseId' => $repair->getHousingCase()->getId(), 'description' => $repair->getDescription(), 'status' => $repair->getWorkflowState(), 'acceptedArtisanId' => $repair->getAcceptedArtisan()?->getId(), 'anomalies' => array_map(static fn (Anomaly $a) => ['id' => $a->getId(), 'description' => $a->getDescription()], $repair->getAnomalies())];
    }
}
