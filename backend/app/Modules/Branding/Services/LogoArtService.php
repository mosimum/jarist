<?php

namespace App\Modules\Branding\Services;

/**
 * Deterministic, transparent, print-safe logo mark renderer.
 * Used when no image model is configured, or when a provider returns a
 * checkerboard placeholder instead of a real transparent mark.
 */
class LogoArtService
{
    private const SIZE = 900;

    /**
     * @param  array<string,string>  $palette
     */
    public function render(array $palette, string $style, string $seed = ''): string
    {
        $out = self::SIZE;
        $s = $out * 2; // supersample for smooth edges

        $primary = $this->rgb($palette['primary'] ?? '#C7F464');
        $accent = $this->rgb($palette['accent'] ?? '#202522');
        $ink = $this->rgb($palette['ink'] ?? '#202522');

        $img = imagecreatetruecolor($s, $s);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefilledrectangle($img, 0, 0, $s, $s, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);

        match ($style) {
            'abstract' => $this->abstract($img, $s, $primary, $accent),
            'monogram' => $this->monogram($img, $s, $primary, $accent),
            default => $this->minimal($img, $s, $primary, $ink, $accent),
        };

        if ($seed !== '') {
            $angle = (int) (crc32($seed) % 15) - 7;
            if ($angle !== 0) {
                $rotated = imagerotate($img, $angle, imagecolorallocatealpha($img, 0, 0, 0, 127));
                if ($rotated !== false) {
                    $img = $rotated;
                }
            }
        }

        $final = imagecreatetruecolor($out, $out);
        imagealphablending($final, false);
        imagesavealpha($final, true);
        imagefilledrectangle($final, 0, 0, $out, $out, imagecolorallocatealpha($final, 0, 0, 0, 127));
        imagealphablending($final, true);
        imagecopyresampled($final, $img, 0, 0, 0, 0, $out, $out, imagesx($img), imagesy($img));

        ob_start();
        imagepng($final);
        $bytes = (string) ob_get_clean();

        return $bytes;
    }

    private function minimal(\GdImage $img, int $s, array $primary, array $ink, array $accent): void
    {
        $primary = imagecolorallocate($img, ...$primary);
        $ink = imagecolorallocate($img, ...$ink);
        $accent = imagecolorallocate($img, ...$accent);
        $c = (int) ($s / 2);

        $this->strokeArc($img, $c, $c, (int) ($s * 0.29), (int) ($s * 0.05), 40, 320, $primary);
        imagefilledellipse($img, $c, $c, (int) ($s * 0.21), (int) ($s * 0.21), $ink);

        $end = deg2rad(320);
        imagefilledellipse(
            $img,
            $c + (int) (cos($end) * $s * 0.29),
            $c + (int) (sin($end) * $s * 0.29),
            (int) ($s * 0.1),
            (int) ($s * 0.1),
            $accent
        );
    }

    /** Smooth arc stroke drawn as overlapping dots (avoids GD thick-arc artefacts). */
    private function strokeArc(\GdImage $img, int $cx, int $cy, int $radius, int $thickness, int $from, int $to, int $color): void
    {
        for ($angle = $from; $angle <= $to; $angle += 1) {
            $rad = deg2rad($angle);
            $x = $cx + (int) (cos($rad) * $radius);
            $y = $cy + (int) (sin($rad) * $radius);
            imagefilledellipse($img, $x, $y, $thickness, $thickness, $color);
        }
    }

    private function abstract(\GdImage $img, int $s, array $primary, array $accent): void
    {
        $primary = imagecolorallocate($img, ...$primary);
        $accent = imagecolorallocate($img, ...$accent);
        $c = (int) ($s / 2);
        $barW = (int) ($s * 0.5);
        $barH = (int) ($s * 0.17);
        $radius = (int) ($barH / 2);

        foreach ([[$primary, -38, -1], [$accent, 38, 1]] as [$color, $angle, $side]) {
            $bar = imagecreatetruecolor($barW, $barH);
            imagealphablending($bar, false);
            imagesavealpha($bar, true);
            imagefilledrectangle($bar, 0, 0, $barW, $barH, imagecolorallocatealpha($bar, 0, 0, 0, 127));
            imagealphablending($bar, true);
            $barColor = imagecolorallocate($bar, ($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF);
            imagefilledrectangle($bar, $radius, 0, $barW - $radius, $barH, $barColor);
            imagefilledellipse($bar, $radius, $radius, $barH, $barH, $barColor);
            imagefilledellipse($bar, $barW - $radius, $radius, $barH, $barH, $barColor);

            $rotated = imagerotate($bar, $angle, imagecolorallocatealpha($bar, 0, 0, 0, 127));
            if ($rotated === false) {
                continue;
            }
            $rw = imagesx($rotated);
            $rh = imagesy($rotated);
            $ox = (int) (($s - $rw) / 2) + (int) ($side * $s * 0.04);
            $oy = (int) ($s * 0.2);
            imagecopy($img, $rotated, $ox, $oy, 0, 0, $rw, $rh);
        }

        imagefilledellipse($img, $c, (int) ($s * 0.8), (int) ($s * 0.13), (int) ($s * 0.13), $primary);
    }

    private function monogram(\GdImage $img, int $s, array $primary, array $accent): void
    {
        $primary = imagecolorallocate($img, ...$primary);
        $accent = imagecolorallocate($img, ...$accent);
        $c = (int) ($s / 2);
        $r = (int) ($s * 0.34);

        $points = [];
        for ($i = 0; $i < 6; $i++) {
            $angle = deg2rad(60 * $i - 90);
            $points[] = $c + (int) (cos($angle) * $r);
            $points[] = $c + (int) (sin($angle) * $r);
        }
        imagefilledpolygon($img, $points, $primary);

        $barW = (int) ($s * 0.052);
        $top = $c - (int) ($s * 0.17);
        $left = $c - (int) ($s * 0.16);
        $right = $c + (int) ($s * 0.16);
        imagefilledrectangle($img, $left, $top, $right, $top + $barW, $accent);
        imagefilledrectangle($img, $c - (int) ($barW / 2), $top, $c + (int) ($barW / 2), $c + (int) ($s * 0.19), $accent);
        imagefilledrectangle($img, $left, $top + (int) ($s * 0.1), $left + (int) ($s * 0.022), $top + (int) ($s * 0.19), $accent);
        imagefilledrectangle($img, $right - (int) ($s * 0.022), $top + (int) ($s * 0.1), $right, $top + (int) ($s * 0.19), $accent);
    }

    /** @return array{0:int,1:int,2:int} */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return [199, 244, 100];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** @return array{0:int,1:int,2:int} */
    private function rgbOf(int $color): array
    {
        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
    }
}
