<?php

namespace App\Support;

use SimpleSoftwareIO\QrCode\Generator;

class LetterPdfAssets
{
    /**
     * Konversi gambar tanda tangan/stempel berlatar putih menjadi PNG transparan (Base64 Data URI)
     * agar dapat menumpuk rapi di atas teks PDF DomPDF tanpa menutupi tulisan.
     */
    public static function toTransparentPngDataUri(string $path, int $whiteThreshold = 205, bool $trim = false): string
    {
        if (!file_exists($path)) {
            return '';
        }

        if (!function_exists('imagecreatetruecolor')) {
            $mime = mime_content_type($path) ?: 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $src = match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            default => false,
        };

        if (!$src) {
            $mime = mime_content_type($path) ?: 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        }

        $width = imagesx($src);
        $height = imagesy($src);

        $dst = imagecreatetruecolor($width, $height);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);

        $fadeStart = max(140, $whiteThreshold - 45);
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($src, $x, $y);
                $srcAlpha = ($rgba & 0x7F000000) >> 24;
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;

                // Pertahankan transparansi asli PNG jika sudah ada
                if ($srcAlpha >= 120) {
                    continue;
                }

                $minChannel = min($r, $g, $b);
                $maxChannel = max($r, $g, $b);
                $chroma = $maxChannel - $minChannel;

                // Piksel mendekati putih/abu terang netral dijadikan transparan halus
                if ($minChannel >= $whiteThreshold && $chroma < 28) {
                    continue;
                }

                $alpha = $srcAlpha;
                if ($minChannel > $fadeStart && $chroma < 45) {
                    $ratio = ($minChannel - $fadeStart) / max(1, ($whiteThreshold - $fadeStart));
                    $computedAlpha = (int) min(127, max(0, round($ratio * 127)));
                    $alpha = max($srcAlpha, $computedAlpha);
                }

                if ($alpha < 120) {
                    if ($x < $minX) $minX = $x;
                    if ($x > $maxX) $maxX = $x;
                    if ($y < $minY) $minY = $y;
                    if ($y > $maxY) $maxY = $y;
                }

                $col = imagecolorallocatealpha($dst, $r, $g, $b, $alpha);
                imagesetpixel($dst, $x, $y, $col);
            }
        }

        $outputImg = $dst;
        if ($trim && $maxX >= $minX && $maxY >= $minY) {
            $cropW = $maxX - $minX + 1;
            $cropH = $maxY - $minY + 1;
            $cropped = imagecreatetruecolor($cropW, $cropH);
            imagealphablending($cropped, false);
            imagesavealpha($cropped, true);
            $cropTransparent = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
            imagefill($cropped, 0, 0, $cropTransparent);
            imagecopy($cropped, $dst, 0, 0, $minX, $minY, $cropW, $cropH);
            imagedestroy($dst);
            $outputImg = $cropped;
        }

        ob_start();
        imagepng($outputImg, null, 6);
        $pngData = ob_get_clean();

        imagedestroy($src);
        imagedestroy($outputImg);

        return $pngData ? ('data:image/png;base64,' . base64_encode($pngData)) : '';
    }

    /**
     * Hasilkan QR Code verifikasi keaslian Surat Tugas sebagai Data URI SVG untuk DomPDF.
     */
    public static function makeQrDataUri(string $url, int $size = 90): string
    {
        if (trim($url) === '') {
            return '';
        }

        $svg = (new Generator())
            ->format('svg')
            ->size($size)
            ->margin(0)
            ->errorCorrection('M')
            ->generate($url);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Hasilkan Barcode batang PDF417 verifikasi keaslian Surat Tugas sebagai Data URI PNG/SVG untuk DomPDF.
     */
    public static function makePdf417DataUri(string $content, float $aspectRatio = 10.0, int $ecl = 1): string
    {
        if (trim($content) === '') {
            return '';
        }

        if (!class_exists(\Com\Tecnick\Barcode\Barcode::class)) {
            return self::makeQrDataUri($content);
        }

        $barcode = new \Com\Tecnick\Barcode\Barcode();
        $type = $ecl >= 0 ? "PDF417,{$aspectRatio},{$ecl}" : "PDF417,{$aspectRatio}";
        $obj = $barcode->getBarcodeObj($type, $content, -3, -4, '#000000', [0, 0, 0, 0]);

        if (function_exists('imagecreatetruecolor')) {
            $png = $obj->getPngData();
            if ($png !== '') {
                return 'data:image/png;base64,' . base64_encode($png);
            }
        }

        return 'data:image/svg+xml;base64,' . base64_encode($obj->getSvgCode());
    }
}
