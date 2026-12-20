<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{AgencyArtisan, Artisan, Housing};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ArtisanSelection
{
    public function __construct(private EntityManagerInterface $em) {}

    /** @return list<Artisan> */
    public function select(Housing $housing): array
    {
        $links = $this->em->getRepository(AgencyArtisan::class)->findBy(['agency' => $housing->getAgency(), 'approved' => true]);
        $partners = array_values(array_filter(array_map(static fn (AgencyArtisan $link) => $link->getArtisan(), $links), static fn (Artisan $artisan) => $artisan->getAvailable() === true && $artisan->getUser()->isActive()));
        if ($partners !== []) { return $partners; }
        if ($housing->getLatitude() === null || $housing->getLongitude() === null) { throw new UnprocessableEntityHttpException('Coordonnées du logement requises pour rechercher les artisans proches.'); }
        $candidates = $this->em->getRepository(Artisan::class)->findBy(['createdByAgency' => null, 'available' => true]);
        $candidates = array_values(array_filter($candidates, static fn (Artisan $a) => $a->getLatitude() !== null && $a->getLongitude() !== null && $a->getUser()->isActive()));
        usort($candidates, fn (Artisan $a, Artisan $b) => $this->distance($housing, $a) <=> $this->distance($housing, $b));
        return array_slice($candidates, 0, 5);
    }

    private function distance(Housing $housing, Artisan $artisan): float
    {
        $lat1 = deg2rad((float) $housing->getLatitude()); $lat2 = deg2rad((float) $artisan->getLatitude());
        $dlon = deg2rad((float) $artisan->getLongitude() - (float) $housing->getLongitude());
        $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dlon / 2) ** 2;
        return 2 * asin(sqrt(min(1, max(0, $h))));
    }
}
