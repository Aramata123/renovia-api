<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

trait Coordinates
{
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)] private ?string $latitude = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)] private ?string $longitude = null;
    public function getLatitude(): ?string { return $this->latitude; }
    public function getLongitude(): ?string { return $this->longitude; }
    public function setCoordinates(?string $latitude, ?string $longitude): void
    {
        if (($latitude === null) !== ($longitude === null) || ($latitude !== null && (!is_numeric($latitude) || !is_numeric($longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180))) {
            throw new \InvalidArgumentException('Coordonnées géographiques invalides.');
        }
        $this->latitude = $latitude; $this->longitude = $longitude;
    }
}
