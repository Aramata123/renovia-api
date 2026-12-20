<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Analysis, HousingCase, OutboxJob};
use App\Http\ApiInput;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

final class AnalysisController extends AbstractController
{
    #[Route('/api/v1/cases/{id}/analyses', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function launch(int $id, EntityManagerInterface $em, \App\Integration\FastApiClient $client): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException(); $this->denyAccessUnlessGranted('AGENCY_EDIT', $case);
        if (!$client->isConfigured()) { throw new \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException(null, 'Connecteur IA non configuré.'); }
        $analysis = $em->wrapInTransaction(function () use ($em, $case): Analysis {
            $analysis = new Analysis($case, new \DateTimeImmutable()); $analysis->markPending(); $em->persist($analysis); $em->flush();
            $em->persist(new OutboxJob('analysis.submit', ['analysisId' => $analysis->getId()])); return $analysis;
        });
        return $this->json(['id' => $analysis->getId(), 'status' => $analysis->getStatus()], 202);
    }

    #[Route('/api/v1/cases/{id}/analyses', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function list(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException(); $this->denyAccessUnlessGranted('AGENCY_VIEW', $case);
        $page = $input->page($request);
        return $this->json(['items' => array_map(static fn (Analysis $a) => ['id' => $a->getId(), 'status' => $a->getStatus(), 'createdAt' => $a->getCreatedAt()->format(DATE_ATOM)], $em->getRepository(Analysis::class)->findBy(['housingCase' => $case], ['id' => 'DESC'], 20, ($page - 1) * 20)), 'page' => $page]);
    }

    #[Route('/api/v1/analyses/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detail(int $id, EntityManagerInterface $em): JsonResponse
    {
        $analysis = $em->find(Analysis::class, $id) ?? throw $this->createNotFoundException(); $this->denyAccessUnlessGranted('AGENCY_VIEW', $analysis);
        return $this->json(['id' => $id, 'status' => $analysis->getStatus(), 'summary' => $analysis->getSummary(), 'modelVersion' => $analysis->getModelVersion(), 'error' => $analysis->getLastError()]);
    }

    #[Route('/api/v1/analyses/{id}/dataset-export', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function export(int $id, Request $request, ApiInput $input, EntityManagerInterface $em, \App\Integration\DatasetCollectorClient $collector): JsonResponse
    {
        $analysis = $em->find(Analysis::class, $id) ?? throw $this->createNotFoundException(); $this->denyAccessUnlessGranted('AGENCY_EDIT', $analysis);
        $input->read($request, ['consent' => [new Assert\NotNull(), new Assert\IsTrue()]]);
        if (!$collector->isConfigured()) { throw new \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException(null, 'Collecte VM4 non configurée.'); }
        $em->persist(new OutboxJob('dataset.export', ['analysisId' => $id, 'consent' => true])); $em->flush();
        return $this->json(['status' => 'queued'], 202);
    }
}
