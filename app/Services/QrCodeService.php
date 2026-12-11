<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Generates a crisp inline SVG QR code without the XML prolog so it embeds cleanly in HTML.
     */
    public function makeSvg(string $content, int $size = 200): string
    {
        $style = new RendererStyle(
            $size,
            2,
            null,
            null,
            Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(11, 15, 26))
        );

        $renderer = new ImageRenderer($style, new SvgImageBackEnd());
        $writer = new Writer($renderer);
        $svg = $writer->writeString($content);

        // Strip XML prolog for clean HTML5 inline embedding
        $svg = preg_replace('/^<\?xml[^>]*\?>\s*/i', '', trim($svg)) ?? $svg;

        return $svg;
    }

    public function makeDataUri(string $content, int $size = 200): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($this->makeSvg($content, $size));
    }
}
