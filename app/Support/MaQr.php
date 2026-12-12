<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class MaQr
{
    /** Mã QR dạng SVG để chèn thẳng vào HTML (bỏ dòng khai báo XML). */
    public static function svg(string $noiDung, int $kichThuoc = 180): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($kichThuoc), new SvgImageBackEnd())))->writeString($noiDung);

        return preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
    }
}
