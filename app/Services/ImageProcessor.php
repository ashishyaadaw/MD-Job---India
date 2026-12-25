<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Re-encodes uploaded images with GD. Re-encoding strips EXIF/GPS metadata and
 * any appended payloads, and the stored name is random — the client file name
 * and extension are never used.
 */
class ImageProcessor
{
    /**
     * @return array{path:string, mime:string, width:int, height:int}
     */
    public function storePostImage(UploadedFile $file): array
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image.');
        }
        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width * $height > 40_000_000) {
            throw new RuntimeException('Image dimensions are not allowed.');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
        };
        if (! $source) {
            throw new RuntimeException('Image could not be decoded.');
        }

        $maxEdge = (int) config('mdjob.uploads.post_image_max_edge');
        $scale = min(1, $maxEdge / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 84);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        $path = 'post-images/'.now()->format('Y/m').'/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($path, $bytes);

        return ['path' => $path, 'mime' => 'image/jpeg', 'width' => $w, 'height' => $h];
    }
}
