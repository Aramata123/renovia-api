<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{RepairRequest, RequestRecipient, User};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class RequestDecision
{
    public function __construct(private EntityManagerInterface $em, private TransitionService $transitions) {}

    public function decide(RequestRecipient $recipient, string $decision, User $actor): void
    {
        $this->em->wrapInTransaction(function () use ($recipient, $decision, $actor): void {
            $request = $recipient->getRequest();
            $this->em->lock($request, LockMode::PESSIMISTIC_WRITE); $this->em->refresh($request);
            $this->em->refresh($recipient);
            if ($request->getWorkflowState() !== 'pending' || $recipient->getWorkflowState() !== 'pending') { throw new ConflictHttpException('Offre déjà traitée ou attribuée.'); }
            $this->transitions->apply($recipient, $decision, $actor);
            if ($decision === 'accept') {
                $this->transitions->apply($request, 'accept', $actor);
                $request->assignAcceptedArtisan($recipient->getArtisan());
            } else {
                $this->em->flush();
                $remaining = $this->em->getConnection()->fetchOne("SELECT COUNT(*) FROM request_recipient WHERE request_id=? AND status='pending'", [$request->getId()]);
                if ((int) $remaining === 0) { $this->transitions->apply($request, 'refuse', $actor); }
            }
        });
    }
}
