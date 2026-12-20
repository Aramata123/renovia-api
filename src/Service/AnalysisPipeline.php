<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{Analysis, Anomaly, OutboxJob};
use App\Integration\FastApiClient;
use Doctrine\ORM\EntityManagerInterface;

/** Proposed result contract; must be validated with the FastAPI team. */
final class AnalysisPipeline
{
    public function __construct(private EntityManagerInterface $em, private FastApiClient $client, private CasePhotoPayload $photos) {}
    public function submit(int $id): void
    {
        $analysis = $this->em->find(Analysis::class, $id) ?? throw new \RuntimeException('Analyse absente.');
        if (in_array($analysis->getStatus(), ['completed', 'failed'], true) || $analysis->getRemoteJobId() !== null) { return; }
        $analysis->start(); $this->em->flush();
        try {
            $response = $this->client->submit(['analysisId' => $id, 'photos' => $this->photos->build($analysis->getHousingCase())], 'analysis-'.$id);
            $this->consume($analysis, $response, 0);
        } catch (\Throwable) {
            // No blind resubmission of a possibly accepted POST.
            $analysis->fail('Soumission IA non aboutie ou résultat invalide ; vérifier le service avant de relancer.');
        }
    }

    public function poll(int $id, int $attempt): void
    {
        $analysis = $this->em->find(Analysis::class, $id) ?? throw new \RuntimeException('Analyse absente.');
        if (in_array($analysis->getStatus(), ['completed', 'failed'], true)) { return; }
        $job = $analysis->getRemoteJobId() ?? throw new \RuntimeException('Référence IA absente.');
        $this->consume($analysis, $this->client->result($job), $attempt);
    }

    private function consume(Analysis $analysis, array $response, int $attempt): void
    {
        if (($response['status'] ?? null) === 'completed') {
            $descriptions = $response['anomalies'] ?? null;
            $summary = $response['summary'] ?? '';
            $version = $response['modelVersion'] ?? '';
            if (!is_string($version) || mb_strlen($version) > 100) { throw new \UnexpectedValueException('Version de modèle invalide.'); }
            if (!is_array($descriptions) || count($descriptions) > 100 || !is_string($summary) || mb_strlen($summary) > 10000) { throw new \UnexpectedValueException('Résultat IA invalide.'); }
            foreach ($descriptions as $description) {
                if (!is_string($description) || trim($description) === '' || mb_strlen($description) > 10000) { throw new \UnexpectedValueException('Anomalie invalide.'); }
            }
            foreach ($descriptions as $description) { $this->em->persist(new Anomaly($analysis, $description)); }
            $analysis->rememberModelVersion($version); $analysis->complete($summary); return;
        }
        if (($response['status'] ?? null) === 'failed') { $analysis->fail('Le service IA a déclaré un échec.'); return; }
        $remote = $response['jobId'] ?? $analysis->getRemoteJobId();
        if (!is_string($remote) || $remote === '' || mb_strlen($remote) > 255 || $attempt >= 60) { $analysis->fail('Réponse IA invalide ou délai de suivi dépassé.'); return; }
        $analysis->rememberRemoteJob($remote);
        $this->em->persist(new OutboxJob('analysis.poll', ['analysisId' => $analysis->getId(), 'attempt' => $attempt + 1], new \DateTimeImmutable('+5 seconds')));
    }
}
