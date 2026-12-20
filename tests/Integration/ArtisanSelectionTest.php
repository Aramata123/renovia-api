<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\{Agency, AgencyArtisan, Artisan, Housing, User};
use App\Service\ArtisanSelection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ArtisanSelectionTest extends KernelTestCase
{
    public function testApprovedPartnersTakePriorityAndFallbackIsOrderedByDistance(): void
    {
        self::bootKernel(); $em = static::getContainer()->get(EntityManagerInterface::class); $em->getConnection()->beginTransaction();
        try {
            $agency = new Agency('Selection'); $housing = new Housing($agency, uniqid('S-')); $housing->setCoordinates('48.85', '2.35');
            $partnerUser = new User(null, uniqid('partner-', true).'@example.test', 'hash', ['ROLE_ARTISAN']);
            $farUser = new User(null, uniqid('far-', true).'@example.test', 'hash', ['ROLE_ARTISAN']);
            $nearUser = new User(null, uniqid('near-', true).'@example.test', 'hash', ['ROLE_ARTISAN']);
            $partner = new Artisan($partnerUser, 'Partenaire', $agency, available: true);
            $far = new Artisan($farUser, 'Loin', available: true); $far->setCoordinates('43.30', '5.37');
            $near = new Artisan($nearUser, 'Proche', available: true); $near->setCoordinates('48.86', '2.36');
            $link = new AgencyArtisan($agency, $partner, true);
            foreach ([$agency, $housing, $partnerUser, $farUser, $nearUser, $partner, $far, $near, $link] as $entity) { $em->persist($entity); } $em->flush();
            $selection = static::getContainer()->get(ArtisanSelection::class);
            self::assertSame([$partner], $selection->select($housing));
            $link->setApproved(false); $em->flush();
            self::assertSame([$near, $far], $selection->select($housing));
            $nearUser->deactivate(); $em->flush();
            self::assertSame([$far], $selection->select($housing));
        } finally { $em->getConnection()->rollBack(); }
    }
}
