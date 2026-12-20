<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\{Agency, Invitation, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class InvitationTest extends WebTestCase
{
    public function testInvitationCreatesTheIntendedRoleAndCannotBeReused(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->getConnection()->beginTransaction();
        try {
            $agency = new Agency('Invitation test');
            $token = bin2hex(random_bytes(32));
            $email = uniqid('invite-', true).'@example.test';
            $invitation = new Invitation($agency, $email, 'ROLE_AGENT', hash('sha256', $token), new \DateTimeImmutable('+1 day'));
            $em->persist($agency); $em->persist($invitation); $em->flush();
            $client->jsonRequest('POST', '/api/v1/invitations/accept', ['token' => $token, 'password' => 'Long-test-password-123!']);
            self::assertResponseIsSuccessful();
            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);
            self::assertSame(['ROLE_AGENT'], $user->getRoles());
            self::assertTrue(password_verify('Long-test-password-123!', $user->getPassword()));
            $client->jsonRequest('POST', '/api/v1/invitations/accept', ['token' => $token, 'password' => 'Long-test-password-123!']);
            self::assertResponseStatusCodeSame(410);
        } finally {
            $em->getConnection()->rollBack();
        }
    }
}
