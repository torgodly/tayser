<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Models\Product;
use GdImage;

/**
 * Simple, clean product pictures for the local demo (the Figma image CDN is not reachable): a
 * 600 px square PNG on a light neutral background with a flat silhouette of the product's kind
 * (phone, headphones, laptop, screen, washer, fridge, air conditioner, charger, card or watch),
 * attached once to the product's «images» collection.
 */
trait DrawsDemoProductImages
{
    private const int IMAGE_SIZE = 600;

    protected function attachDemoImage(Product $product, string $kind): void
    {
        if ($product->getMedia(Product::IMAGES)->isNotEmpty()) {
            return;
        }

        $image = imagecreatetruecolor(self::IMAGE_SIZE, self::IMAGE_SIZE) ?: throw new \RuntimeException('GD is unavailable.');
        imageantialias($image, true);
        imagefill($image, 0, 0, $this->color($image, 0xF4F5F6));
        $this->drawKind($image, $kind);

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        $product->addMediaFromString($png)->usingName($kind)->usingFileName("{$kind}.png")->toMediaCollection(Product::IMAGES);
    }

    private function drawKind(GdImage $image, string $kind): void
    {
        [$dark, $mid, $light, $accent] = [$this->color($image, 0x1F2A2E), $this->color($image, 0x5E6B71), $this->color($image, 0xD3D7DA), $this->color($image, 0x137144)];

        match ($kind) {
            'phone' => $this->phone($image, $dark, $mid),
            'headphones' => $this->headphones($image, $dark, $mid),
            'laptop' => $this->laptop($image, $dark, $mid, $light),
            'screen' => $this->screen($image, $dark, $accent),
            'washer' => $this->washer($image, $light, $mid, $dark),
            'fridge' => $this->fridge($image, $light, $mid),
            'ac' => $this->airConditioner($image, $light, $mid),
            'card' => $this->card($image, $accent, $light),
            'watch' => $this->watch($image, $dark, $mid),
            default => $this->charger($image, $light, $mid),
        };
    }

    private function watch(GdImage $image, int $dark, int $mid): void
    {
        $this->roundedBox($image, 250, 90, 350, 510, 30, $mid);
        imagefilledellipse($image, 300, 300, 210, 210, $dark);
        imagefilledellipse($image, 300, 300, 170, 170, $mid);
    }

    private function phone(GdImage $image, int $dark, int $mid): void
    {
        $this->roundedBox($image, 205, 90, 395, 510, 34, $dark);
        $this->roundedBox($image, 217, 104, 383, 496, 26, $mid);
        imagefilledellipse($image, 300, 122, 14, 14, $dark);
    }

    private function headphones(GdImage $image, int $dark, int $mid): void
    {
        imagesetthickness($image, 26);
        imagearc($image, 300, 300, 330, 330, 180, 360, $dark);
        imagesetthickness($image, 1);
        $this->roundedBox($image, 120, 290, 195, 450, 30, $dark);
        $this->roundedBox($image, 405, 290, 480, 450, 30, $dark);
        $this->roundedBox($image, 135, 305, 180, 435, 20, $mid);
        $this->roundedBox($image, 420, 305, 465, 435, 20, $mid);
    }

    private function laptop(GdImage $image, int $dark, int $mid, int $light): void
    {
        $this->roundedBox($image, 150, 160, 450, 370, 14, $dark);
        imagefilledrectangle($image, 166, 176, 434, 354, $mid);
        imagefilledpolygon($image, [120, 380, 480, 380, 510, 420, 90, 420], $dark);
        imagefilledrectangle($image, 260, 392, 340, 400, $light);
    }

    private function screen(GdImage $image, int $dark, int $accent): void
    {
        $this->roundedBox($image, 80, 150, 520, 410, 10, $dark);
        imagefilledrectangle($image, 92, 162, 508, 398, $accent);
        imagefilledrectangle($image, 285, 410, 315, 455, $dark);
        $this->roundedBox($image, 210, 450, 390, 466, 6, $dark);
    }

    private function washer(GdImage $image, int $light, int $mid, int $dark): void
    {
        $this->roundedBox($image, 160, 100, 440, 500, 18, $light);
        imagefilledrectangle($image, 160, 160, 440, 166, $mid);
        imagefilledellipse($image, 300, 330, 200, 200, $mid);
        imagefilledellipse($image, 300, 330, 150, 150, $dark);
        imagefilledellipse($image, 395, 130, 22, 22, $mid);
    }

    private function fridge(GdImage $image, int $light, int $mid): void
    {
        $this->roundedBox($image, 200, 70, 400, 530, 16, $light);
        imagefilledrectangle($image, 200, 230, 400, 236, $mid);
        imagefilledrectangle($image, 370, 120, 378, 200, $mid);
        imagefilledrectangle($image, 370, 270, 378, 380, $mid);
    }

    private function airConditioner(GdImage $image, int $light, int $mid): void
    {
        $this->roundedBox($image, 90, 220, 510, 360, 24, $light);
        imagefilledrectangle($image, 120, 320, 480, 328, $mid);
        imagefilledrectangle($image, 120, 338, 480, 342, $mid);
        imagefilledellipse($image, 470, 250, 12, 12, $mid);
    }

    private function card(GdImage $image, int $accent, int $light): void
    {
        $this->roundedBox($image, 130, 190, 470, 410, 22, $accent);
        imagefilledrectangle($image, 130, 240, 470, 270, $light);
        $this->roundedBox($image, 160, 340, 260, 370, 6, $light);
    }

    private function charger(GdImage $image, int $light, int $mid): void
    {
        $this->roundedBox($image, 220, 220, 380, 420, 28, $light);
        imagefilledrectangle($image, 265, 160, 280, 220, $mid);
        imagefilledrectangle($image, 320, 160, 335, 220, $mid);
        imagefilledellipse($image, 300, 330, 36, 36, $mid);
    }

    private function roundedBox(GdImage $image, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        imagefilledrectangle($image, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($image, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);

        foreach ([[$x1 + $radius, $y1 + $radius], [$x2 - $radius, $y1 + $radius], [$x1 + $radius, $y2 - $radius], [$x2 - $radius, $y2 - $radius]] as [$x, $y]) {
            imagefilledellipse($image, $x, $y, $radius * 2, $radius * 2, $color);
        }
    }

    private function color(GdImage $image, int $hex): int
    {
        return (int) imagecolorallocate($image, ($hex >> 16) & 0xFF, ($hex >> 8) & 0xFF, $hex & 0xFF);
    }
}
