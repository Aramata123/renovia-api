<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Anomaly, Analysis, User};
use App\Http\ApiInput;
use App\Service\TransitionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class AnomalyController extends AbstractController
{
    #[Route('/api/v1/anomalies/{id}/history', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function history(int $id, EntityManagerInterface $em): JsonResponse
    {
        $anomaly = $em->find(Anomaly::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $anomaly);
        $items = $em->getRepository(\App\Entity\WorkflowHistory::class)->findBy(['subjectType' => Anomaly::class, 'subjectId' => $id, 'agency' => $anomaly->getAgency()], ['id' => 'DESC'], 100);
        return $this->json(['items' => array_map(static fn (\App\Entity\WorkflowHistory $item) => ['from' => $item->getFromState(), 'to' => $item->getToState(), 'transition' => $item->getTransition(), 'at' => $item->getOccurredAt()->format(DATE_ATOM)], $items)]);
    }

    #[Route('/api/v1/analyses/{id}/anomalies', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function list(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $analysis = $em->find(Analysis::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $analysis);
        $page = $input->page($request);
        $items = $em->getRepository(Anomaly::class)->findBy(['analysis' => $analysis], ['id' => 'ASC'], 20, ($page - 1) * 20);
        return $this->json(['items' => array_map(static fn (Anomaly $item) => ['id' => $item->getId(), 'description' => $item->getDescription(), 'status' => $item->getWorkflowState()], $items), 'page' => $page]);
    }

    #[Route('/api/v1/anomalies/{id}', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $anomaly = $em->find(Anomaly::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $anomaly);
        $data = $input->read($request, ['description' => [new Assert\Type('string'), new Assert\NotBlank(), new Assert\Length(max: 10000)]]);
        $anomaly->updateDescription($data['description']);
        $em->flush();
        return $this->json(['id' => $id, 'description' => $anomaly->getDescription()]);
    }

    #[Route('/api/v1/anomalies/{id}/decision', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function decide(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, TransitionService $transitions, EntityManagerInterface $em): JsonResponse
    {
        $anomaly = $em->find(Anomaly::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $anomaly);
        $data = $input->read($request, ['decision' => new Assert\Choice(choices: ['accept', 'refuse'])]);
        $em->wrapInTransaction(function () use ($em, $anomaly, $transitions, $data, $user): void {
            $em->lock($anomaly, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
            $em->refresh($anomaly);
            $transitions->apply($anomaly, $data['decision'], $user);
        });
        return $this->json(['id' => $id, 'status' => $anomaly->getWorkflowState()]);
    }
}
