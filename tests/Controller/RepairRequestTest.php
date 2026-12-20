<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\{Agency, AgencyArtisan, Analysis, Anomaly, Artisan, Housing, HousingCase, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RepairRequestTest extends WebTestCase
{
    public function testOnlyOneInvitedArtisanCanAcceptAndOtherAccountsCannotAccess(): void
    {
        $client = static::createClient(); $client->disableReboot();
        $em = static::getContainer()->get(EntityManagerInterface::class); $em->getConnection()->beginTransaction();
        try {
            $agency = new Agency('Requests');
            $password = 'Long-test-password-123!';
            $user = new User($agency, uniqid('agent-', true).'@example.test', password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]));
            $aUser = new User(null, uniqid('a-', true).'@example.test', password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), ['ROLE_ARTISAN']);
            $bUser = new User(null, uniqid('b-', true).'@example.test', password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), ['ROLE_ARTISAN']);
            $outsider = new User(null, uniqid('out-', true).'@example.test', password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), ['ROLE_ARTISAN']);
            $a = new Artisan($aUser, 'Partner A', $agency, available: true);
            $b = new Artisan($bUser, 'Partner B', $agency, available: true);
            $housing = new Housing($agency, uniqid('REQUEST-'));
            $case = new HousingCase($housing, 'Test', $user);
            $analysis = new Analysis($case, new \DateTimeImmutable()); $anomaly = new Anomaly($analysis, 'Anomalie confirmée'); $anomaly->setWorkflowState('accepted');
            foreach ([$agency, $user, $aUser, $bUser, $outsider, $a, $b, $housing, $case, $analysis, $anomaly, new AgencyArtisan($agency, $a, true), new AgencyArtisan($agency, $b, true)] as $entity) { $em->persist($entity); }
            $em->flush();
            $login = function (User $u) use ($client, $password): array {
                $client->jsonRequest('POST', '/api/v1/auth/login', ['email' => $u->getEmail(), 'password' => $password]);
                self::assertResponseIsSuccessful();
                return ['HTTP_AUTHORIZATION' => 'Bearer '.json_decode($client->getResponse()->getContent(), true)['token']];
            };
            $staff = $login($user);
            $client->jsonRequest('POST', '/api/v1/cases/'.$case->getId().'/requests', ['description' => 'Réparer', 'anomalyIds' => [$anomaly->getId()]], $staff);
            self::assertResponseStatusCodeSame(201);
            $id = json_decode($client->getResponse()->getContent(), true)['id'];
            $first = (int) $em->getConnection()->fetchOne('SELECT id FROM request_recipient WHERE request_id=? AND artisan_id=?', [$id, $a->getId()]);
            $second = (int) $em->getConnection()->fetchOne('SELECT id FROM request_recipient WHERE request_id=? AND artisan_id=?', [$id, $b->getId()]);
            $alienHeaders = $login($outsider);
            $client->request('GET', '/api/v1/requests/'.$id, server: $alienHeaders); self::assertResponseStatusCodeSame(404);
            $aHeaders = $login($aUser);
            $client->jsonRequest('POST', '/api/v1/recipients/'.$second.'/decision', ['decision' => 'accept'], $aHeaders); self::assertResponseStatusCodeSame(404);
            $client->jsonRequest('POST', '/api/v1/recipients/'.$first.'/decision', ['decision' => 'accept'], $aHeaders); self::assertResponseIsSuccessful();
            self::assertSame('accepted', json_decode($client->getResponse()->getContent(), true)['requestStatus']);
            $client->jsonRequest('POST', '/api/v1/recipients/'.$first.'/quotes', ['currency' => 'EUR', 'lines' => [['description' => 'Réparation', 'quantity' => '2.00', 'unitPriceExclTax' => '45.50', 'vatRate' => '20.00']]], $aHeaders);
            self::assertResponseStatusCodeSame(201);
            $quote = json_decode($client->getResponse()->getContent(), true);
            self::assertSame('109.20', $quote['total']);
            $client->request('GET', '/api/v1/quotes/'.$quote['id'], server: $alienHeaders); self::assertResponseStatusCodeSame(404);
            $client->jsonRequest('POST', '/api/v1/quotes/'.$quote['id'].'/decision', ['decision' => 'accept'], $aHeaders); self::assertResponseStatusCodeSame(403);
            $client->jsonRequest('POST', '/api/v1/quotes/'.$quote['id'].'/decision', ['decision' => 'accept'], $staff); self::assertResponseIsSuccessful();
            $interventionId = json_decode($client->getResponse()->getContent(), true)['interventionId'];
            self::assertNotNull($interventionId);
            $client->jsonRequest('POST', '/api/v1/interventions/'.$interventionId.'/transition', ['transition' => 'complete'], $aHeaders); self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', '/api/v1/interventions/'.$interventionId.'/transition', ['transition' => 'review'], $staff); self::assertResponseIsSuccessful();
            self::assertSame('needs_review', json_decode($client->getResponse()->getContent(), true)['status']);
            $client->jsonRequest('POST', '/api/v1/interventions/'.$interventionId.'/transition', ['transition' => 'resume'], $aHeaders); self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', '/api/v1/interventions/'.$interventionId.'/transition', ['transition' => 'complete'], $aHeaders); self::assertResponseIsSuccessful();
            self::assertSame('completed', json_decode($client->getResponse()->getContent(), true)['status']);
            $bHeaders = $login($bUser);
            $client->jsonRequest('POST', '/api/v1/recipients/'.$second.'/decision', ['decision' => 'accept'], $bHeaders); self::assertResponseStatusCodeSame(409);
            self::assertSame($a->getId(), (int) $em->getConnection()->fetchOne('SELECT accepted_artisan_id FROM repair_request WHERE id=?', [$id]));
        } finally { $em->getConnection()->rollBack(); }
    }
}
