<?php

namespace Database\Seeders\SampleData;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Writes a small placeholder "transfer receipt" PNG to the private disk under a random
 * name (the same rules as a real proof upload) and returns its path.
 */
final class SampleProofImage
{
    public function store(): string
    {
        $image = imagecreatetruecolor(480, 240);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        $ink = imagecolorallocate($image, 15, 42, 61);
        imagestring($image, 5, 24, 40, 'SAMPLE TRANSFER RECEIPT', $ink);
        imagestring($image, 4, 24, 90, 'Development data only. Not a real payment.', $ink);

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        $path = 'payment-proofs/'.Str::random(40).'.png';
        Storage::disk('local')->put($path, $png);

        return $path;
    }
}
