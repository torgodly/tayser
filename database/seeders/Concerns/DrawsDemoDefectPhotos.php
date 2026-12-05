<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Plain stand-in photos for demo replacement requests (the customer's photos of a defect, the store's inspection
 * photos): a 480 px JPEG of a grey product face with a dark mark where the defect is, written to a temporary file and
 * handed to the actions as an upload.
 */
trait DrawsDemoDefectPhotos
{
    /**
     * @return list<UploadedFile>
     */
    private function defectPhotos(int $count, string $prefix = 'defect'): array
    {
        return array_map(fn (int $index): UploadedFile => $this->defectPhoto("{$prefix}-{$index}", $index), range(1, $count));
    }

    private function defectPhoto(string $name, int $variant): UploadedFile
    {
        $image = imagecreatetruecolor(480, 480) ?: throw new RuntimeException('GD is unavailable.');
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 0xEE, 0xF0, 0xF1));
        imagefilledrectangle($image, 60, 80, 420, 400, (int) imagecolorallocate($image, 0x3A, 0x44, 0x48));
        imagefilledrectangle($image, 76, 96, 404, 384, (int) imagecolorallocate($image, 0x5E, 0x6B, 0x71));
        imagesetthickness($image, 6);
        $mark = (int) imagecolorallocate($image, 0xC6, 0x28, 0x28);
        imageline($image, 140 + 40 * $variant, 110, 200 + 30 * $variant, 370, $mark);
        imageellipse($image, 170 + 35 * $variant, 240, 120, 120, $mark);

        $path = sys_get_temp_dir().'/replacement-'.Str::ulid()->toBase32().'.jpg';
        imagejpeg($image, $path, 85);

        return new UploadedFile($path, "{$name}.jpg", 'image/jpeg', null, true);
    }
}
