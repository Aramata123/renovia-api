<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\{Agency, Analysis, Anomaly, Housing, HousingCase, User, WorkflowHistory};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AnomalyTest extends WebTestCase
{
    public function testDecisionIsRecordedAndCannotBeChangedAfterFinalization(): void
    {
        $client = static::createClient(); $client->disableReboot();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->getConnection()->beginTransaction();
        try {
            $agency = new Agency('Anomaly tests');
            $email = uniqid('anomaly-', true).'@example.test';
            $user = new User($agency, $email, password_hash('Anomaly-password-123!', PASSWORD_BCRYPT, ['cost' => 4]));
            $housing = new Housing($agency, uniqid('A-'));
            $case = new HousingCase($housing, 'Test', $user);
            $analysis = new Analysis($case, new \DateTimeImmutable());
            $anomaly = new Anomaly($analysis, 'Description IA');
            foreach ([$agency, $user, $housing, $case, $analysis, $anomaly] as $entity) { $em->persist($entity); }
            $em->flush(); $id = $anomaly->getId();
            $client->jsonRequest('POST', '/api/v1/auth/login', ['email' => $email, 'password' => 'Anomaly-password-123!']);
            $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.json_decode($client->getResponse()->getContent(), true)['token']];
            $client->jsonRequest('PATCH', '/api/v1/anomalies/'.$id, ['description' => 'Correction agent'], $headers);
            self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', '/api/v1/anomalies/'.$id.'/decision', ['decision' => 'accept'], $headers);
            self::assertResponseIsSuccessful();
            self::assertSame('accepted', json_decode($client->getResponse()->getContent(), true)['status']);
            $client->request('GET', '/api/v1/anomalies/'.$id.'/history', server: $headers);
            self::assertCount(1, json_decode($client->getResponse()->getContent(), true)['items']);
            $client->jsonRequest('POST', '/api/v1/anomalies/'.$id.'/decision', ['decision' => 'refuse'], $headers);
            self::assertResponseStatusCodeSame(409);
            self::assertSame(1, $em->getConnection()->fetchOne('SELECT COUNT(*) FROM workflow_history WHERE subject_id = ? AND subject_type = ?', [$id, Anomaly::class]));
        } finally { $em->getConnection()->rollBack(); }
    }
}
