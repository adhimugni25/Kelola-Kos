<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class QrCodeService
{
    public function dataUri(string $text, int $size = 220): string
    {
        return (new Builder(
            writer: new PngWriter(),
            data: $text,
            size: $size,
            margin: 8,
        ))->build()->getDataUri();
    }
}
