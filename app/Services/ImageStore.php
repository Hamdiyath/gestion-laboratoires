<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores an uploaded picture, reduced to a reasonable size. Encoding it again also
 * removes the hidden data of the original file, such as the GPS position.
 *
 * The original file is kept as is when GD cannot read its format on this server.
 */
class ImageStore
{
    public const MAX_SIDE = 1600;

    private const JPEG_QUALITY = 82;

    /** Above this size, decoding would use too much memory. */
    private const MAX_PIXELS = 24_000_000;

    public function store(UploadedFile $file, string $directory, string $disk): string
    {
        $content = $this->reduce($file);

        if ($content === null) {
            return $file->store($directory, $disk);
        }

        $path = $directory.'/'.Str::random(40).'.'.$file->extension();
        Storage::disk($disk)->put($path, $content);

        return $path;
    }

    private function reduce(UploadedFile $file): ?string
    {
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [0, 0];
        $format = match ($file->getMimeType()) {
            'image/jpeg' => 'jpeg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if ($format === null || $width * $height === 0 || $width * $height > self::MAX_PIXELS
            || ! function_exists("imagecreatefrom{$format}") || ! function_exists("image{$format}")) {
            return null;
        }

        $image = @("imagecreatefrom{$format}")($file->getRealPath());

        if (! $image instanceof GdImage) {
            return null;
        }

        $image = $this->resize($this->upright($image, $file, $format), $format);

        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image, null, self::JPEG_QUALITY),
            'webp' => imagewebp($image, null, self::JPEG_QUALITY),
            'png' => imagepng($image, null, 9),
        };

        return ob_get_clean() ?: null;
    }

    /** Phones store the rotation in the file's hidden data, which is about to be lost. */
    private function upright(GdImage $image, UploadedFile $file, string $format): GdImage
    {
        if ($format !== 'jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match ((@exif_read_data($file->getRealPath()) ?: [])['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function resize(GdImage $image, string $format): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $target = imagecreatetruecolor($newWidth, $newHeight);

        if ($format !== 'jpeg') {
            imagealphablending($target, false);
            imagesavealpha($target, true);
        }

        imagecopyresampled($target, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $target;
    }
}
