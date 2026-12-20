<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{User, WorkflowHistory};
use App\Workflow\WorkflowSubject;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Workflow\Registry;

final class TransitionService
{
    public function __construct(private Registry $registry, private EntityManagerInterface $em) {}

    public function apply(WorkflowSubject $subject, string $transition, User $actor): void
    {
        $machine = $this->registry->get($subject);
        if (!$machine->can($subject, $transition)) { throw new ConflictHttpException('Transition impossible depuis cet état.'); }
        $from = $subject->getWorkflowState();
        $machine->apply($subject, $transition);
        $id = $subject->getId() ?? throw new \LogicException('Le sujet doit être persisté avant une transition.');
        $type = $this->em->getClassMetadata($subject::class)->getName();
        $this->em->persist(new WorkflowHistory($subject->getAgency(), $actor, $type, $id, $from, $subject->getWorkflowState(), $transition));
    }
}
