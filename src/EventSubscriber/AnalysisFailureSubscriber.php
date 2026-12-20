<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\{Analysis, OutboxJob};
use App\Message\DeliverOutbox;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;

final class AnalysisFailureSubscriber implements EventSubscriberInterface
{
    public function __construct(private ManagerRegistry $registry, private LoggerInterface $logger) {}
    public static function getSubscribedEvents(): array { return [WorkerMessageFailedEvent::class => ['onFailed', -100]]; }
    public function onFailed(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        if ($event->willRetry() || !$message instanceof DeliverOutbox) { return; }
        try {
            $em = $this->registry->getManager();
            if ($em instanceof \Doctrine\ORM\EntityManagerInterface && !$em->isOpen()) { $em = $this->registry->resetManager(); }
            $job = $em->find(OutboxJob::class, $message->id);
            if ($job === null || !str_starts_with($job->getKind(), 'analysis.')) { return; }
            $analysis = $em->find(Analysis::class, $job->getPayload()['analysisId']);
            if ($analysis !== null && $analysis->getStatus() !== 'completed') { $analysis->fail('Traitement interrompu après les tentatives autorisées. Vérifier la file des erreurs.'); $em->flush(); }
        } catch (\Throwable) { $this->logger->error('Unable to persist terminal analysis failure', ['outbox_id' => $message->id]); }
    }
}
