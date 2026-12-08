<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandKit;
use App\Models\BrandMockup;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;

class BrandMockupService
{
    public function render(BrandKit $kit): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $primary = $kit->palette['primary'] ?? '#C7F464';
        $accent = $kit->palette['accent'] ?? $primary;
        [$pr, $pg, $pb] = $this->rgb($primary);
        [$ar, $ag, $ab] = $this->rgb($accent);

        $base = BrandMockup::where('is_active', true)->latest()->first();
        $width = 1600;
        $height = 1000;
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        if ($base && Storage::disk('public')->exists($base->base_path)) {
            $source = @imagecreatefromstring((string) Storage::disk('public')->get($base->base_path));
            if ($source) {
                $width = imagesx($source);
                $height = imagesy($source);
                imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
                imagedestroy($source);
            }
        }

        if (! $base) {
            // Neutral desk background + stationery surfaces.
            $bg = imagecolorallocate($canvas, 246, 243, 237);
            imagefilledrectangle($canvas, 0, 0, $width, $height, $bg);
            $desk = imagecolorallocate($canvas, 234, 229, 220);
            imagefilledrectangle($canvas, 0, 700, $width, $height, $desk);

            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 140, 170, 860, 560, $white);
            imagefilledrectangle($canvas, 930, 220, 1420, 520, $white);
            imagefilledrectangle($canvas, 980, 620, 1380, 850, $white);
            imagefilledrectangle($canvas, 180, 650, 720, 860, $white);

            imagefilledrectangle($canvas, 140, 170, 860, 190, imagecolorallocate($canvas, $pr, $pg, $pb));
            imagefilledrectangle($canvas, 930, 220, 1420, 240, imagecolorallocate($canvas, $pr, $pg, $pb));
            imagefilledrectangle($canvas, 980, 620, 1380, 640, imagecolorallocate($canvas, $ar, $ag, $ab));

            for ($i = 0; $i < 4; $i++) {
                $line = imagecolorallocate($canvas, 214, 219, 210);
                imagefilledrectangle($canvas, 980, 700 + ($i * 28), 1300 - ($i * 60), 708 + ($i * 28), $line);
                imagefilledrectangle($canvas, 200, 710 + ($i * 28), 640 - ($i * 50), 718 + ($i * 28), $line);
            }
        }

        $logoPath = $this->logoPath($kit);
        if ($logoPath) {
            if ($base) {
                $box = $base->logo_box ?: [];
                $this->pasteLogo($canvas, $logoPath, $box);
            } else {
                // Letterhead corner + business card mark.
                $this->pasteLogo($canvas, $logoPath, ['x' => 700, 'y' => 205, 'width' => 130, 'height' => 130]);
                $this->pasteLogo($canvas, $logoPath, ['x' => 1230, 'y' => 300, 'width' => 120, 'height' => 120]);
            }
        }

        $path = 'brand-mockups/rendered/'.$kit->id.'.png';
        Storage::disk('public')->makeDirectory('brand-mockups/rendered');
        imagepng($canvas, Storage::disk('public')->path($path));
        imagedestroy($canvas);

        $kit->forceFill(['mockup_path' => $path])->save();

        return $path;
    }

    /**
     * Composite a transparent logo onto an opaque canvas (per-pixel alpha).
     *
     * @param  array<string,int|string>  $box
     */
    private function pasteLogo(\GdImage $canvas, string $logoPath, array $box): void
    {
        $logo = @imagecreatefromstring((string) file_get_contents($logoPath));
        if (! $logo) {
            return;
        }

        $x = (int) ($box['x'] ?? 980);
        $y = (int) ($box['y'] ?? 270);
        $w = max(40, (int) ($box['width'] ?? 300));
        $h = max(40, (int) ($box['height'] ?? 150));

        $logoW = imagesx($logo);
        $logoH = imagesy($logo);
        $scale = min($w / max(1, $logoW), $h / max(1, $logoH));
        $newW = max(1, (int) ($logoW * $scale));
        $newH = max(1, (int) ($logoH * $scale));

        $resized = imagecreatetruecolor($newW, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefilledrectangle($resized, 0, 0, $newW, $newH, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $logo, 0, 0, 0, 0, $newW, $newH, $logoW, $logoH);
        imagedestroy($logo);

        $destX = $x + (int) (($w - $newW) / 2);
        $destY = $y + (int) (($h - $newH) / 2);
        $cache = [];

        for ($px = 0; $px < $newW; $px++) {
            for ($py = 0; $py < $newH; $py++) {
                $rgba = imagecolorat($resized, $px, $py);
                if ((($rgba >> 24) & 0x7F) > 100) {
                    continue;
                }
                $key = $rgba & 0xFFFFFF;
                if (! isset($cache[$key])) {
                    $cache[$key] = imagecolorallocate($canvas, ($rgba >> 16) & 0xFF, ($rgba >> 8) & 0xFF, $rgba & 0xFF);
                }
                imagesetpixel($canvas, $destX + $px, $destY + $py, $cache[$key]);
            }
        }

        imagedestroy($resized);
    }

    private function logoPath(BrandKit $kit): ?string
    {
        if (! $kit->selected_logo_asset_id) {
            return null;
        }

        $asset = MediaAsset::find($kit->selected_logo_asset_id);
        if (! $asset || ! Storage::disk('local')->exists($asset->disk_path)) {
            return null;
        }

        return Storage::disk('local')->path($asset->disk_path);
    }

    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return [199, 244, 100];
        }

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
