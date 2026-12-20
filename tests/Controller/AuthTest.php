<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\{Agency, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthTest extends WebTestCase
{
    public function testJwtLoginAndProtectedProfile(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertStringEndsWith('_test', $em->getConnection()->getDatabase());
        $em->getConnection()->beginTransaction();
        try {
            $agency = new Agency('Authentication test');
            $email = uniqid('jwt-', true).'@example.test';
            $user = new User($agency, $email, password_hash('Test-password-123!', PASSWORD_BCRYPT, ['cost' => 4]));
            $em->persist($agency);
            $em->persist($user);
            $em->flush();

            $client->jsonRequest('POST', '/api/v1/auth/login', ['email' => $email, 'password' => 'Test-password-123!']);
            self::assertResponseIsSuccessful();
            $body = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertNotEmpty($body['token']);
            $client->request('GET', '/api/v1/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$body['token']]);
            self::assertResponseIsSuccessful();
            $profile = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($email, $profile['email']);
            self::assertArrayNotHasKey('password', $profile);
            self::assertArrayNotHasKey('passwordHash', $profile);

            $client->request('GET', '/api/v1/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$body['token'].'invalid']);
            self::assertResponseStatusCodeSame(401);
            $expired = static::getContainer()->get(\Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface::class)->encode(['username' => $email, 'roles' => ['ROLE_AGENT'], 'iat' => time() - 120, 'exp' => time() - 60]);
            $client->request('GET', '/api/v1/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$expired]);
            self::assertResponseStatusCodeSame(401);
            $client->jsonRequest('POST', '/api/v1/auth/login', ['email' => $email, 'password' => 'Wrong-password']);
            self::assertResponseStatusCodeSame(401);
        } finally {
            $em->getConnection()->rollBack();
        }
    }

    public function testAnonymousProfileIsDenied(): void
    {
        static::createClient()->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testMalformedJsonIsRejected(): void
    {
        static::createClient()->request('POST', '/api/v1/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: '{invalid');
        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderSame('content-type', 'application/json');
    }
}
