<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\{Agency, Analysis, Anomaly, Document, Housing, HousingCase, Photo, User};
use App\Enum\DocumentKind;
use App\Integration\FastApiClient;
use App\Service\{AnalysisPipeline, CasePhotoPayload, PhotoStorage};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\{MockHttpClient, Response\MockResponse};
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AnalysisPipelineTest extends KernelTestCase
{
    public function testResultsArePersistedOnceAndInvalidResultsFailCleanly(): void
    {
        self::bootKernel(); $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class); $em->getConnection()->beginTransaction();
        $source = tempnam(sys_get_temp_dir(), 'renovia-ai-'); $image = imagecreatetruecolor(20, 20); imagepng($image, $source); imagedestroy($image);
        $storage = $container->get(PhotoStorage::class); $key = null;
        try {
            $stored = $storage->store(new UploadedFile($source, 'test.png', 'image/png', test: true)); $key = $stored['key'];
            $agency = new Agency('Pipeline'); $user = new User($agency, uniqid('ai-', true).'@example.test', 'hash');
            $housing = new Housing($agency, uniqid('AI-')); $case = new HousingCase($housing, 'Test', $user);
            $document = new Document($case, $user, DocumentKind::PHOTO, 'test.png', $key, 'image/jpeg', $stored['size']);
            $photo = new Photo($document); $analysis = new Analysis($case, new \DateTimeImmutable()); $analysis->markPending();
            foreach ([$agency, $user, $housing, $case, $document, $photo, $analysis] as $entity) { $em->persist($entity); } $em->flush();
            $calls = 0;
            $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$calls): MockResponse {
                ++$calls; self::assertSame('POST', $method);
                $payload = json_decode($options['body'], true); self::assertCount(1, $payload['photos']);
                self::assertArrayNotHasKey('email', $payload); self::assertArrayNotHasKey('address', $payload);
                return new MockResponse('{"status":"completed","summary":"Test","modelVersion":"test-v1","anomalies":["Humidité"]}');
            });
            $pipeline = new AnalysisPipeline($em, new FastApiClient($http, 'https://ia.example.test', '/analyses', 'test-key'), $container->get(CasePhotoPayload::class));
            $pipeline->submit($analysis->getId()); $em->flush(); $pipeline->submit($analysis->getId());
            self::assertSame(1, $calls); self::assertSame('completed', $analysis->getStatus()); self::assertSame('test-v1', $analysis->getModelVersion());
            self::assertSame(1, $em->getRepository(Anomaly::class)->count(['analysis' => $analysis]));
            $invalid = new Analysis($case, new \DateTimeImmutable()); $invalid->markPending(); $em->persist($invalid); $em->flush();
            $badPipeline = new AnalysisPipeline($em, new FastApiClient(new MockHttpClient(new MockResponse('{"status":"completed","anomalies":[null]}')), 'https://ia.example.test', '/analyses', 'test-key'), $container->get(CasePhotoPayload::class));
            $badPipeline->submit($invalid->getId()); $em->flush();
            self::assertSame('failed', $invalid->getStatus()); self::assertSame(0, $em->getRepository(Anomaly::class)->count(['analysis' => $invalid]));
        } finally { $em->getConnection()->rollBack(); if ($key !== null) { $storage->remove($key); } unlink($source); }
    }
}
