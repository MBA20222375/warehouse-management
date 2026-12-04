<?php

namespace App\Support;

use Picqer\Barcode\BarcodeGeneratorSVG;

class Barcode
{
    /** Code 128 barcode as inline SVG (scans with any handheld scanner). */
    public static function svg(string $code, int $height = 40, float $widthFactor = 1.6): string
    {
        return (new BarcodeGeneratorSVG)->getBarcode($code, BarcodeGeneratorSVG::TYPE_CODE_128, $widthFactor, $height);
    }

    /** A random EAN-13 style code (12 digits + check digit), used for in-house labels. */
    public static function generate(): string
    {
        $digits = '2'.str_pad((string) random_int(0, 99999999999), 11, '0', STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split($digits) as $i => $d) {
            $sum += (int) $d * ($i % 2 === 0 ? 1 : 3);
        }

        return $digits.((10 - $sum % 10) % 10);
    }
}
