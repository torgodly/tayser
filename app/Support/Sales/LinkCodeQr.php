<?php

declare(strict_types=1);

namespace App\Support\Sales;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * The QR the customer scans from their app to claim an in-store cart (MW-1.2 «ربط الزبون»): the 8-character link
 * code as an SVG data URI, drawn by the bacon/bacon-qr-code renderer Fortify already ships for two-factor QR codes.
 */
final class LinkCodeQr
{
    public const int SIZE = 192;

    public static function dataUri(string $code): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(self::SIZE, 0), new SvgImageBackEnd)))->writeString($code);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
