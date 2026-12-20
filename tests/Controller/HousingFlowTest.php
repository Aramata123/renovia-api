<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\{Agency, Housing, Photo, User};
use App\Service\PhotoStorage;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HousingFlowTest extends WebTestCase
{
    public function testAgencyRegistrationHousingHistoryAndTenantIsolation(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertStringEndsWith('_test', $em->getConnection()->getDatabase());
        $em->getConnection()->beginTransaction();
        $photoKey = null;
        $sourceImage = null;
        try {
            $email = uniqid('admin-', true).'@example.test';
            $client->jsonRequest('POST', '/api/v1/agencies/register', ['name' => 'Agence HTTP', 'email' => $email, 'password' => 'Long-test-password-123!']);
            self::assertResponseStatusCodeSame(201);
            $client->jsonRequest('POST', '/api/v1/auth/login', ['email' => $email, 'password' => 'Long-test-password-123!']);
            self::assertResponseIsSuccessful();
            $token = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['token'];
            $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];

            $otherAgency = new Agency('Foreign');
            $foreignHousing = new Housing($otherAgency, 'PRIVATE');
            $em->persist($otherAgency);
            $em->persist($foreignHousing);
            $em->flush();
            $foreignId = $foreignHousing->getId();
            $em->clear();
            $client->jsonRequest('POST', '/api/v1/housing', ['reference' => 'HTTP-001', 'surfaceM2' => '55.75'], $headers);
            self::assertResponseStatusCodeSame(201);
            $id = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['id'];
            $client->jsonRequest('PUT', '/api/v1/housing/'.$id, ['reference' => 'HTTP-UPDATED', 'surfaceM2' => '55.75'], $headers);
            self::assertResponseIsSuccessful();
            $client->request('GET', '/api/v1/housing', server: $headers);
            self::assertResponseIsSuccessful();
            $items = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['items'];
            self::assertCount(1, $items);
            self::assertSame('55.75', $items[0]['surfaceM2']);
            $client->request('GET', '/api/v1/housing/'.$foreignId, server: $headers);
            self::assertResponseStatusCodeSame(404);

            $client->jsonRequest('POST', '/api/v1/housing/'.$id.'/cases', ['title' => 'Premier dossier'], $headers);
            self::assertResponseStatusCodeSame(201);
            $caseId = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['id'];
            $sourceImage = tempnam(sys_get_temp_dir(), 'renovia-http-');
            $image = imagecreatetruecolor(400, 200);
            imagepng($image, $sourceImage);
            imagedestroy($image);
            $client->request('POST', '/api/v1/cases/'.$caseId.'/photos', files: ['file' => new UploadedFile($sourceImage, 'photo.png', 'image/png', test: true)], server: $headers);
            self::assertResponseStatusCodeSame(201);
            $photoId = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['id'];
            $photoKey = $em->find(Photo::class, $photoId)->getDocument()->getStorageKey();
            $client->request('GET', '/api/v1/photos/'.$photoId.'?thumbnail=1', server: $headers);
            self::assertResponseIsSuccessful();
            self::assertResponseHeaderSame('Content-Type', 'image/jpeg');
            $client->jsonRequest('PUT', '/api/v1/cases/'.$caseId, ['title' => 'Titre corrigé', 'comment' => 'Test'], $headers);
            self::assertResponseIsSuccessful();
            $client->request('GET', '/api/v1/cases/'.$caseId, server: $headers);
            self::assertResponseIsSuccessful();
            self::assertSame('Titre corrigé', json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['title']);
            $client->request('POST', '/api/v1/cases/'.$caseId.'/close', server: $headers);
            self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', '/api/v1/housing/'.$id.'/cases', ['title' => 'Nouveau traitement'], $headers);
            self::assertResponseStatusCodeSame(201);
            $client->request('GET', '/api/v1/housing/'.$id.'/cases', server: $headers);
            self::assertCount(2, json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['items']);

            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);
            $user->deactivate();
            $em->flush();
            $client->request('GET', '/api/v1/me', server: $headers);
            self::assertResponseStatusCodeSame(401);
        } finally {
            $em->getConnection()->rollBack();
            if ($photoKey !== null) {
                static::getContainer()->get(PhotoStorage::class)->remove($photoKey);
            }
            if ($sourceImage !== null && is_file($sourceImage)) {
                unlink($sourceImage);
            }
        }
    }

    public function testRegistrationCannotInjectRoles(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/v1/artisans/register', ['name' => 'Test', 'email' => 'unused@example.test', 'password' => 'Long-test-password-123!', 'roles' => ['ROLE_AGENCY_ADMIN']]);
        self::assertResponseStatusCodeSame(422);
    }
}
