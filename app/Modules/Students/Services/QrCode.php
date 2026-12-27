<?php

namespace App\Modules\Students\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    /**
     * Render a value as an inline <svg> element.
     */
    public static function svg(string $value): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 2), new SvgImageBackEnd)))
            ->writeString($value, ecLevel: ErrorCorrectionLevel::M());

        return trim(substr($svg, (int) strpos($svg, '<svg')));
    }
}
