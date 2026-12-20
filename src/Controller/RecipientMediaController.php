<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{HousingCase, Photo, RequestRecipient, User};
use App\Http\ApiInput;
use App\Security\BusinessAccess;
use App\Service\PhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{BinaryFileResponse, JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class RecipientMediaController extends AbstractController
{
    #[Route('/api/v1/cases/{id}/photos', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function casePhotos(int $id, Request $request, ApiInput $input, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException(); $this->denyAccessUnlessGranted('AGENCY_VIEW', $case);
        return $this->json($this->photos($case, $input->page($request), $em, '/api/v1/photos/'));
    }

    #[Route('/api/v1/recipients/{id}/photos', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function recipientPhotos(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, BusinessAccess $access, EntityManagerInterface $em): JsonResponse
    {
        return $access->run(RequestRecipient::class, $id, $user, fn (RequestRecipient $r) => $this->json($this->photos($r->getRequest()->getHousingCase(), $input->page($request), $em, '/api/v1/recipients/'.$id.'/photos/')));
    }

    #[Route('/api/v1/recipients/{id}/photos/{photoId}', methods: ['GET'], requirements: ['id' => '\d+', 'photoId' => '\d+'])]
    public function recipientFile(int $id, int $photoId, Request $request, #[CurrentUser] User $user, BusinessAccess $access, EntityManagerInterface $em, PhotoStorage $storage): BinaryFileResponse
    {
        return $access->run(RequestRecipient::class, $id, $user, function (RequestRecipient $recipient) use ($photoId, $em, $request, $storage): BinaryFileResponse {
            $photo = $em->find(Photo::class, $photoId) ?? throw $this->createNotFoundException();
            if ($photo->getDocument()->getHousingCase()->getId() !== $recipient->getRequest()->getHousingCase()->getId()) { throw $this->createNotFoundException(); }
            $path = $storage->path($photo->getDocument()->getStorageKey(), $request->query->getBoolean('thumbnail'));
            if (!is_file($path)) { throw $this->createNotFoundException(); }
            return $this->file($path, 'photo.jpg', 'inline');
        });
    }

    private function photos(HousingCase $case, int $page, EntityManagerInterface $em, string $prefix): array
    {
        $photos = $em->getRepository(Photo::class)->createQueryBuilder('p')->join('p.document', 'd')->where('d.housingCase=:case')->setParameter('case', $case)->orderBy('p.id', 'DESC')->setMaxResults(20)->setFirstResult(($page - 1) * 20)->getQuery()->getResult();
        return ['items' => array_map(static fn (Photo $p) => ['id' => $p->getId(), 'url' => $prefix.$p->getId(), 'thumbnailUrl' => $prefix.$p->getId().'?thumbnail=1'], $photos), 'page' => $page];
    }
}
