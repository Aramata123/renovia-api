<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Intervention, User};
use App\Http\ApiInput;
use App\Security\BusinessAccess;
use App\Service\TransitionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class InterventionController extends AbstractController
{
    #[Route('/api/v1/interventions', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] User $user, ApiInput $input, BusinessAccess $access, EntityManagerInterface $em): JsonResponse
    {
        $page = $input->page($request);
        if ($user->getAgency() !== null && (in_array('ROLE_AGENT', $user->getRoles(), true) || in_array('ROLE_AGENCY_ADMIN', $user->getRoles(), true))) {
            $ids = array_map(static fn (Intervention $i) => $i->getId(), $em->getRepository(Intervention::class)->findBy([], ['id' => 'DESC'], 20, ($page - 1) * 20));
        } else {
            $this->denyAccessUnlessGranted('ROLE_ARTISAN');
            $ids = $em->getConnection()->fetchFirstColumn('SELECT i.id FROM intervention i JOIN repair_quote q ON q.id=i.quote_id JOIN request_recipient rr ON rr.id=q.recipient_id JOIN artisan a ON a.id=rr.artisan_id WHERE a.user_id=? ORDER BY i.id DESC LIMIT 20 OFFSET '.(($page - 1) * 20), [$user->getId()]);
        }
        $items = [];
        foreach ($ids as $id) { $items[] = $access->run(Intervention::class, (int) $id, $user, static fn (Intervention $i) => ['id' => $i->getId(), 'quoteId' => $i->getQuote()->getId(), 'status' => $i->getWorkflowState()]); }
        return $this->json(['items' => $items, 'page' => $page]);
    }

    #[Route('/api/v1/interventions/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detail(int $id, #[CurrentUser] User $user, BusinessAccess $access): JsonResponse
    {
        return $access->run(Intervention::class, $id, $user, fn (Intervention $item) => $this->json(['id' => $id, 'quoteId' => $item->getQuote()->getId(), 'status' => $item->getWorkflowState()]));
    }

    #[Route('/api/v1/interventions/{id}/transition', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function transition(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, BusinessAccess $access, TransitionService $transitions, EntityManagerInterface $em): JsonResponse
    {
        $data = $input->read($request, ['transition' => new Assert\Choice(choices: ['complete', 'review', 'resume'])]);
        if ($data['transition'] === 'review') { $this->denyAccessUnlessGranted('ROLE_AGENT'); }
        else { $this->denyAccessUnlessGranted('ROLE_ARTISAN'); }
        return $access->run(Intervention::class, $id, $user, function (Intervention $item) use ($transitions, $data, $user, $em): JsonResponse {
            $em->wrapInTransaction(function () use ($item, $transitions, $data, $user, $em): void {
                $em->lock($item, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE); $em->refresh($item); $transitions->apply($item, $data['transition'], $user);
            });
            return $this->json(['id' => $item->getId(), 'status' => $item->getWorkflowState()]);
        }, agencyOnly: $data['transition'] === 'review');
    }
}
