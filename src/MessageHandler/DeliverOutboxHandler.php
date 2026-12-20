<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\{Analysis, Anomaly, OutboxJob};
use App\Integration\DatasetCollectorClient;
use App\Message\DeliverOutbox;
use App\Service\{AnalysisPipeline, CasePhotoPayload, NotificationRenderer};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler]
final class DeliverOutboxHandler
{
    public function __construct(private EntityManagerInterface $em, private NotificationRenderer $renderer, private TransportInterface $mail, private AnalysisPipeline $analyses, private DatasetCollectorClient $collector, private CasePhotoPayload $photos) {}
    public function __invoke(DeliverOutbox $message): void
    {
        $kind = null;
        try {
            $this->em->wrapInTransaction(function () use ($message, &$kind): void {
                $job = $this->em->find(OutboxJob::class, $message->id);
                if ($job === null) { return; }
                $this->em->lock($job, LockMode::PESSIMISTIC_WRITE); $this->em->refresh($job);
                if ($job->isDelivered()) { return; }
                $kind = $job->getKind(); $data = $job->getPayload();
                if (str_starts_with($kind, 'email.')) { $this->mail->send($this->renderer->render($kind, $data)); }
                elseif ($kind === 'analysis.submit') { $this->analyses->submit($data['analysisId']); }
                elseif ($kind === 'analysis.poll') { $this->analyses->poll($data['analysisId'], $data['attempt']); }
                elseif ($kind === 'dataset.export') {
                    if (($data['consent'] ?? false) !== true) { throw new UnrecoverableMessageHandlingException('Consentement de transfert absent.'); }
                    $analysis = $this->em->find(Analysis::class, $data['analysisId']) ?? throw new \RuntimeException('Analyse absente.');
                    $anomalies = $this->em->getRepository(Anomaly::class)->findBy(['analysis' => $analysis]);
                    $this->collector->export('analysis-'.$analysis->getId().'-export-'.$message->id, ['photos' => $this->photos->build($analysis->getHousingCase()), 'corrections' => array_map(static fn (Anomaly $a) => ['description' => $a->getDescription(), 'validation' => $a->getWorkflowState()], $anomalies)]);
                } else { throw new UnrecoverableMessageHandlingException('Type de tâche inconnu.'); }
                $job->markDelivered();
            });
        } catch (\Throwable $error) {
            if ($kind === 'analysis.submit') { throw new UnrecoverableMessageHandlingException('Soumission IA incertaine : aucune répétition automatique du POST.', 0, $error); }
            throw $error;
        }
    }
}
