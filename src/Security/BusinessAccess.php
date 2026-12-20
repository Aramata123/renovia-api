<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\{Intervention, Quote, RepairRequest, RequestRecipient, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\{AccessDeniedHttpException, NotFoundHttpException};

/** Narrow exception to agency isolation for artisans explicitly receiving a request. */
final class BusinessAccess
{
    public function __construct(private EntityManagerInterface $em) {}

    public function run(string $class, int $id, User $actor, callable $operation, bool $agencyOnly = false): mixed
    {
        if (!$actor->isActive()) { throw new AccessDeniedHttpException(); }
        $isStaff = $actor->getAgency() !== null && (in_array('ROLE_AGENT', $actor->getRoles(), true) || in_array('ROLE_AGENCY_ADMIN', $actor->getRoles(), true));
        if ($isStaff) {
            $subject = $this->em->find($class, $id) ?? throw new NotFoundHttpException();
            if (!$subject instanceof \App\Workflow\WorkflowSubject || $subject->getAgency()->getId() !== $actor->getAgency()->getId()) { throw new AccessDeniedHttpException(); }
            return $operation($subject);
        }
        if ($agencyOnly || !in_array('ROLE_ARTISAN', $actor->getRoles(), true)) { throw new AccessDeniedHttpException(); }
        $sql = match ($class) {
            RepairRequest::class => 'SELECT rr.id FROM request_recipient rr JOIN artisan a ON a.id=rr.artisan_id WHERE rr.request_id=? AND a.user_id=?',
            RequestRecipient::class => 'SELECT rr.id FROM request_recipient rr JOIN artisan a ON a.id=rr.artisan_id WHERE rr.id=? AND a.user_id=?',
            Quote::class => 'SELECT q.id FROM repair_quote q JOIN request_recipient rr ON rr.id=q.recipient_id JOIN artisan a ON a.id=rr.artisan_id WHERE q.id=? AND a.user_id=?',
            Intervention::class => 'SELECT i.id FROM intervention i JOIN repair_quote q ON q.id=i.quote_id JOIN request_recipient rr ON rr.id=q.recipient_id JOIN artisan a ON a.id=rr.artisan_id WHERE i.id=? AND a.user_id=?',
            default => throw new \LogicException('Type métier non pris en charge.'),
        };
        if ($this->em->getConnection()->fetchOne($sql, [$id, $actor->getId()]) === false) { throw new NotFoundHttpException(); }
        $filters = $this->em->getFilters(); $scoped = $filters->isEnabled('agency');
        if ($scoped) { $filters->suspend('agency'); }
        try { return $operation($this->em->find($class, $id) ?? throw new NotFoundHttpException()); }
        finally { if ($scoped) { $filters->restore('agency'); } }
    }
}
