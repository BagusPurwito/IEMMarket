<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ImageStorageService
{
    public const MAX_FILE_BYTES = 3145728; // 3 MB

    private const MAX_IMAGE_PIXELS = 12000000;

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function diskName(): string
    {
        $disk = (string) config('filesystems.default', 'public');

        // Local private disk is not publicly routable; store public assets on the public disk.
        return $disk === 'local' ? 'public' : $disk;
    }

    public function privateDiskName(): string
    {
        $disk = (string) config('filesystems.private_disk', 'local');
        if ($disk === 'public') {
            throw new InvalidArgumentException('Private uploads cannot use the public filesystem disk.');
        }

        return $disk;
    }

    public function storeUploadedImage(
        UploadedFile $file,
        string $directory,
        ?string $previousPath = null,
        int $maxDimension = 1200,
        int $quality = 82,
        ?string $targetDisk = null,
        bool $private = false,
    ): string {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Uploaded image is invalid.');
        }

        if ($maxDimension < 1 || $quality < 0 || $quality > 100) {
            throw new InvalidArgumentException('Image dimensions and quality are invalid.');
        }

        $size = $file->getSize();
        if ($size === false || $size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Image size must not exceed 3MB.');
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Only JPG, JPEG, PNG, and WEBP images are allowed.');
        }

        $binary = @file_get_contents($file->getRealPath());
        $imageInfo = $binary === false ? false : @getimagesizefromstring($binary);
        if ($binary === false || $imageInfo === false || ($imageInfo['mime'] ?? null) !== $mime) {
            throw new InvalidArgumentException('File contents are not a valid image.');
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > intdiv(self::MAX_IMAGE_PIXELS, $height)) {
            throw new InvalidArgumentException('Image dimensions must not exceed 12 megapixels.');
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            throw new InvalidArgumentException('Unable to decode image via GD.');
        }

        try {
            $webpBinary = $this->encodeResizedWebp($source, $maxDimension, $quality);
        } finally {
            imagedestroy($source);
        }

        $diskName = $targetDisk ?? $this->diskName();
        if ($private && $diskName === 'public') {
            throw new InvalidArgumentException('Private uploads cannot use the public filesystem disk.');
        }

        $path = trim($directory, '/') . '/' . Str::uuid()->toString() . '.webp';
        $options = $private ? ['visibility' => 'private'] : [];
        if (! Storage::disk($diskName)->put($path, $webpBinary, $options)) {
            throw new RuntimeException('Failed to save optimized image.');
        }

        if ($previousPath !== null && $previousPath !== $path) {
            $this->delete($previousPath, $diskName);
        }

        return $path;
    }

    public function storePrivateUploadedImage(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 1200,
        int $quality = 82,
    ): string {
        return $this->storeUploadedImage(
            $file,
            $directory,
            null,
            $maxDimension,
            $quality,
            $this->privateDiskName(),
            true,
        );
    }

    public function delete(?string $path, ?string $diskName = null): void
    {
        if (! $path || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        $disk = Storage::disk($diskName ?? $this->diskName());
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    public function deletePrivate(?string $path): void
    {
        $this->delete($path, $this->privateDiskName());
    }

    private function encodeResizedWebp(\GdImage $source, int $maxDimension, int $quality): string
    {
        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        $scale = min(1.0, $maxDimension / max(1, max($srcWidth, $srcHeight)));
        $targetWidth = max(1, (int) round($srcWidth * $scale));
        $targetHeight = max(1, (int) round($srcHeight * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($canvas === false) {
            throw new RuntimeException('Unable to allocate GD canvas.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $srcWidth,
            $srcHeight
        );

        ob_start();
        try {
            $encoded = imagewebp($canvas, null, $quality);
            $webpBinary = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($canvas);
        }

        if (! $encoded || $webpBinary === false) {
            throw new RuntimeException('Failed to encode WebP image.');
        }

        return $webpBinary;
    }
}
