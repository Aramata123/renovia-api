<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class PhotoStorage
{
    public function __construct(#[Autowire('%kernel.project_dir%/var/storage')] private string $root)
    {
    }

    public function store(UploadedFile $file): array
    {
        if (!$file->isValid() || $file->getSize() > 8 * 1024 * 1024 || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new UnprocessableEntityHttpException('Photo JPEG, PNG ou WebP de moins de 8 Mio attendue.');
        }
        $size = @getimagesize($file->getPathname());
        if ($size === false || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 6000000) {
            throw new UnprocessableEntityHttpException('Image invalide ou supérieure à 6 mégapixels.');
        }
        $source = @imagecreatefromstring(file_get_contents($file->getPathname()));
        if ($source === false) {
            throw new UnprocessableEntityHttpException('Image illisible.');
        }
        if (!is_dir($this->root.'/photos') && !mkdir($this->root.'/photos', 0700, true) && !is_dir($this->root.'/photos')) {
            throw new \RuntimeException('Stockage indisponible.');
        }
        $key = 'photos/'.bin2hex(random_bytes(16)).'.jpg';
        try {
            $this->resize($source, $size[0], $size[1], 1920, $this->path($key));
            $this->resize($source, $size[0], $size[1], 320, $this->path($key, true));
        } catch (\Throwable $error) {
            $this->remove($key);
            throw $error;
        } finally {
            imagedestroy($source);
        }
        return ['key' => $key, 'size' => filesize($this->path($key))];
    }

    public function path(string $key, bool $thumbnail = false): string
    {
        if (!preg_match('#^photos/[a-f0-9]{32}\.jpg$#D', $key)) {
            throw new \InvalidArgumentException('Référence de stockage invalide.');
        }
        return $this->root.'/'.($thumbnail ? substr($key, 0, -4).'.thumb.jpg' : $key);
    }

    public function remove(string $key): void
    {
        foreach ([$this->path($key), $this->path($key, true)] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function resize(\GdImage $source, int $width, int $height, int $max, string $path): void
    {
        $ratio = min(1, $max / max($width, $height));
        $w = max(1, (int) round($width * $ratio));
        $h = max(1, (int) round($height * $ratio));
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $w, $h, $width, $height);
        try {
            if (!imagejpeg($image, $path, 85)) {
                throw new \RuntimeException('Écriture de l’image impossible.');
            }
            chmod($path, 0600);
        } finally {
            imagedestroy($image);
        }
    }
}
