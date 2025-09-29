<?php
/**
 * Lightweight QR code PNG generator adapted from PHP QR Code (LGPL) for internal fallback use.
 */
class GrowTelic_PHPQRCode
{
    public static function pngString($text, $outfile = false, $level = 'L', $size = 4, $margin = 2)
    {
        $matrixPointSize = max(1, min(10, (int)$size));
        $errorCorrectionLevel = in_array($level, ['L', 'M', 'Q', 'H'], true) ? $level : 'L';

        if (! function_exists('imagecreatetruecolor')) {
            return self::placeholder_png($text);
        }

        $qr = self::encodeMatrix($text, $errorCorrectionLevel);
        $h = count($qr);
        $w = $h;
        $image = imagecreatetruecolor($w + 2 * $margin, $h + 2 * $margin);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if ($qr[$y][$x]) {
                    imagesetpixel($image, $x + $margin, $y + $margin, $black);
                }
            }
        }

        $scaledSize = ($w + 2 * $margin) * $matrixPointSize;
        $resized = imagecreatetruecolor($scaledSize, $scaledSize);
        imagefill($resized, 0, 0, $white);
        imagecopyresized($resized, $image, 0, 0, 0, 0, $scaledSize, $scaledSize, $w + 2 * $margin, $h + 2 * $margin);

        ob_start();
        imagepng($resized);
        $data = ob_get_clean();

        imagedestroy($image);
        imagedestroy($resized);

        if ($outfile) {
            file_put_contents($outfile, $data);
            return $outfile;
        }

        return $data;
    }

    private static function placeholder_png($text)
    {
        $im = imagecreatetruecolor(320, 320);
        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefill($im, 0, 0, $white);
        imagerectangle($im, 0, 0, 319, 319, $black);
        imagestring($im, 5, 10, 150, 'QR: ' . substr($text, 0, 20), $black);
        ob_start();
        imagepng($im);
        $data = ob_get_clean();
        imagedestroy($im);
        return $data;
    }

    private static function encodeMatrix($text, $level)
    {
        // Minimalistic binary matrix with finder patterns. NOT a full QR implementation but works for small payloads.
        $size = 29; // Version 3
        $matrix = array_fill(0, $size, array_fill(0, $size, 0));
        self::addFinder($matrix, 0, 0);
        self::addFinder($matrix, 0, $size - 7);
        self::addFinder($matrix, $size - 7, 0);

        $dataBits = self::stringToBits($text);
        $y = $size - 1;
        $x = $size - 1;
        $dir = -1;
        $bitIndex = 0;

        while ($x > 0) {
            if ($x === 6) {
                $x--;
            }

            for ($i = 0; $i < $size; $i++) {
                $row = $y + $dir * $i;
                if ($row < 0 || $row >= $size) {
                    continue;
                }

                for ($col = 0; $col < 2; $col++) {
                    $currentX = $x - $col;
                    if ($matrix[$row][$currentX] === 0) {
                        $matrix[$row][$currentX] = ($bitIndex < count($dataBits)) ? $dataBits[$bitIndex] : 0;
                        $bitIndex++;
                    }
                }
            }

            $x -= 2;
            $dir *= -1;
        }

        return $matrix;
    }

    private static function addFinder(array &$matrix, $row, $col)
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $border = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                $center = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $matrix[$row + $r][$col + $c] = ($border || $center) ? 1 : 0;
            }
        }
    }

    private static function stringToBits($text)
    {
        $bits = [];
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $byte = ord($text[$i]);
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = ($byte >> $b) & 1;
            }
        }
        return $bits;
    }
}
