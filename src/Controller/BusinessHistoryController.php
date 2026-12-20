<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Intervention, Quote, RepairRequest, User, WorkflowHistory};
use App\Security\BusinessAccess;
use App\Workflow\WorkflowSubject;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class BusinessHistoryController extends AbstractController
{
    #[Route('/api/v1/{resource}/{id}/history', methods: ['GET'], requirements: ['resource' => 'requests|quotes|interventions', 'id' => '\d+'])]
    public function history(string $resource, int $id, #[CurrentUser] User $user, BusinessAccess $access, EntityManagerInterface $em): JsonResponse
    {
        $class = match ($resource) { 'requests' => RepairRequest::class, 'quotes' => Quote::class, 'interventions' => Intervention::class, default => throw $this->createNotFoundException() };
        return $access->run($class, $id, $user, function (WorkflowSubject $subject) use ($class, $id, $em): JsonResponse {
            $items = $em->getRepository(WorkflowHistory::class)->findBy(['subjectType' => $class, 'subjectId' => $id, 'agency' => $subject->getAgency()], ['id' => 'DESC'], 100);
            return $this->json(['items' => array_map(static fn (WorkflowHistory $h) => ['from' => $h->getFromState(), 'to' => $h->getToState(), 'transition' => $h->getTransition(), 'at' => $h->getOccurredAt()->format(DATE_ATOM)], $items)]);
        });
    }
}
