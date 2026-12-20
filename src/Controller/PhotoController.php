<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Document, HousingCase, Photo, User};
use App\Enum\DocumentKind;
use App\Service\PhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{BinaryFileResponse, JsonResponse, Request};
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class PhotoController extends AbstractController
{
    #[Route('/api/v1/cases/{id}/photos', name: 'api_photo_upload', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function upload(int $id, Request $request, #[CurrentUser] User $user, PhotoStorage $storage, EntityManagerInterface $em): JsonResponse
    {
        $case = $em->find(HousingCase::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_EDIT', $case);
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new UnprocessableEntityHttpException('Champ multipart file attendu.');
        }
        $stored = $storage->store($file);
        try {
            $name = mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255);
            $document = new Document($case, $user, DocumentKind::PHOTO, $name, $stored['key'], 'image/jpeg', $stored['size']);
            $photo = new Photo($document);
            $em->persist($document);
            $em->persist($photo);
            $em->flush();
            return $this->json(['id' => $photo->getId(), 'url' => '/api/v1/photos/'.$photo->getId(), 'thumbnailUrl' => '/api/v1/photos/'.$photo->getId().'?thumbnail=1'], 201);
        } catch (\Throwable $error) {
            $storage->remove($stored['key']);
            throw $error;
        }
    }

    #[Route('/api/v1/photos/{id}', name: 'api_photo_download', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function download(int $id, Request $request, PhotoStorage $storage, EntityManagerInterface $em): BinaryFileResponse
    {
        $photo = $em->find(Photo::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted('AGENCY_VIEW', $photo);
        $path = $storage->path($photo->getDocument()->getStorageKey(), $request->query->getBoolean('thumbnail'));
        if (!is_file($path)) {
            throw $this->createNotFoundException();
        }
        return $this->file($path, 'photo.jpg', 'inline');
    }
}
