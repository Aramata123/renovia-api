<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class AgencyContextSubscriber implements EventSubscriberInterface
{
    public function __construct(private Security $security, private EntityManagerInterface $em)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 0]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }
        $filters = $this->em->getFilters();
        if ($filters->isEnabled('agency')) {
            $filters->disable('agency');
        }
        $user = $this->security->getUser();
        if ($user instanceof User) {
            // Independent artisans have no direct access to an agency's housing directory.
            $filters->enable('agency')->setParameter('agency_id', $user->getAgency()?->getId() ?? 0);
        }
    }
}
