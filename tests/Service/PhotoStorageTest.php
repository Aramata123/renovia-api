<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\PhotoStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class PhotoStorageTest extends TestCase
{
    public function testImageIsNormalizedAndThumbnailIsBounded(): void
    {
        $source = tempnam(sys_get_temp_dir(), 'renovia-photo-');
        $image = imagecreatetruecolor(800, 400);
        imagepng($image, $source);
        imagedestroy($image);
        $storage = new PhotoStorage(dirname(__DIR__, 2).'/var/test-storage');
        $key = null;
        try {
            $result = $storage->store(new UploadedFile($source, '../../unsafe.png', 'image/png', test: true));
            $key = $result['key'];
            self::assertMatchesRegularExpression('#^photos/[a-f0-9]{32}\.jpg$#', $key);
            self::assertSame('image/jpeg', mime_content_type($storage->path($key)));
            self::assertSame([320, 160], array_slice(getimagesize($storage->path($key, true)), 0, 2));
        } finally {
            if ($key !== null) {
                $storage->remove($key);
            }
            unlink($source);
        }
    }

    public function testDisguisedTextIsNotAcceptedAsPhoto(): void
    {
        $source = tempnam(sys_get_temp_dir(), 'renovia-invalid-');
        file_put_contents($source, '<script>not a photo</script>');
        try {
            $this->expectException(UnprocessableEntityHttpException::class);
            (new PhotoStorage(dirname(__DIR__, 2).'/var/test-storage'))->store(new UploadedFile($source, 'photo.jpg', 'image/jpeg', test: true));
        } finally {
            unlink($source);
        }
    }
}
