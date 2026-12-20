<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{HousingCase, Photo};
use Doctrine\ORM\EntityManagerInterface;

final class CasePhotoPayload
{
    public function __construct(private EntityManagerInterface $em, private PhotoStorage $storage) {}
    public function build(HousingCase $case): array
    {
        $photos = $this->em->getRepository(Photo::class)->createQueryBuilder('p')->join('p.document', 'd')->where('d.housingCase = :case')->setParameter('case', $case)->orderBy('p.id', 'ASC')->setMaxResults(11)->getQuery()->getResult();
        if ($photos === [] || count($photos) > 10) { throw new \RuntimeException('Le traitement attend de 1 à 10 photos.'); }
        $items = []; $total = 0;
        foreach ($photos as $photo) {
            $path = $this->storage->path($photo->getDocument()->getStorageKey());
            if (!is_file($path)) { throw new \RuntimeException('Photo source absente.'); }
            $total += filesize($path);
            if ($total > 10 * 1024 * 1024) { throw new \RuntimeException('Lot de photos supérieur à 10 Mio.'); }
            $contents = file_get_contents($path);
            if ($contents === false) { throw new \RuntimeException('Photo illisible.'); }
            $items[] = ['photoId' => $photo->getId(), 'mimeType' => 'image/jpeg', 'base64' => base64_encode($contents)];
        }
        return $items;
    }
}
