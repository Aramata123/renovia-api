<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\{Agency, Housing, User};
use App\Security\AgencyVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class AgencyVoterTest extends TestCase
{
    public function testCrossAgencyAccessAndUserManagement(): void
    {
        $agency = new Agency('Own');
        $otherAgency = new Agency('Other');
        $user = new User($agency, 'agent@example.test', 'hash');
        $token = new UsernamePasswordToken($user, 'api', $user->getRoles());
        $voter = new AgencyVoter();
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, new Housing($agency, 'A'), ['AGENCY_VIEW']));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, new Housing($otherAgency, 'B'), ['AGENCY_VIEW']));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $agency, ['USER_MANAGE']));
        $admin = new User($agency, 'admin@example.test', 'hash', ['ROLE_AGENCY_ADMIN']);
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(new UsernamePasswordToken($admin, 'api', $admin->getRoles()), $agency, ['USER_MANAGE']));
        $admin->deactivate();
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(new UsernamePasswordToken($admin, 'api', $admin->getRoles()), $agency, ['USER_MANAGE']));
    }
}
