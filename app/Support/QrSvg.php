<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Throwable;

/**
 * QR code as inline SVG, rendered on our own server.
 * No GD/Imagick and no third-party QR service: the TOTP secret never leaves the site.
 * Returns null when it cannot be rendered (e.g. missing extension), so the page
 * can still fall back to the manual key.
 */
final class QrSvg
{
    public static function make(string $text, int $size = 220): ?string
    {
        try {
            $writer = new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd));
            $svg = $writer->writeString($text);

            // Drop the XML prolog so it can be embedded inline in HTML.
            return trim(preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
