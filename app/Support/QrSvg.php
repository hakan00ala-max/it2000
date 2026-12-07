<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * QR code as inline SVG, rendered on our own server.
 * Only the QR encoder of bacon/bacon-qr-code is used; the SVG is written by hand,
 * so no GD, Imagick or XMLWriter is needed, and no third-party QR service sees the secret.
 * Returns null when it cannot be rendered, so the page can still fall back to the manual key.
 */
final class QrSvg
{
    public static function make(string $text, int $size = 220): ?string
    {
        try {
            $matrix = Encoder::encode($text, ErrorCorrectionLevel::M(), Encoder::DEFAULT_BYTE_MODE_ENCODING)->getMatrix();
            $n = $matrix->getWidth();
            $quiet = 2;
            $path = '';
            for ($y = 0; $y < $n; $y++) {
                for ($x = 0; $x < $n; $x++) {
                    if ($matrix->get($x, $y) === 1) {
                        $path .= 'M'.($x + $quiet).' '.($y + $quiet).'h1v1h-1z';
                    }
                }
            }
            $box = $n + 2 * $quiet;

            return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$box.' '.$box.'" shape-rendering="crispEdges">'
                .'<rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="'.$path.'"/></svg>';
        } catch (Throwable $e) {
            Log::warning('2FA QR could not be rendered: '.get_class($e).': '.$e->getMessage());

            return null;
        }
    }
}
