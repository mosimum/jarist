<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandKit;
use App\Models\BrandMockupTemplate;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BrandMockupRenderService
{
    /** @return list<array{id:string,name:string,type:string,path:string}> */
    public function render(BrandKit $kit, bool $force = false): array
    {
        $logoPath = $this->logoPath($kit);
        if (! $logoPath) {
            return [];
        }

        return BrandMockupTemplate::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->get()
            ->map(function (BrandMockupTemplate $template) use ($kit, $logoPath, $force) {
                $relative = 'brand-mockups/rendered/'.$kit->id.'/'.$template->id.'.png';
                $disk = Storage::disk('public');
                $basePath = $disk->path($template->base_path);
                $outPath = $disk->path($relative);

                $stale = $force
                    || ! is_file($outPath)
                    || filemtime($outPath) < max(
                        is_file($basePath) ? filemtime($basePath) : 0,
                        filemtime($logoPath) ?: 0,
                        $template->updated_at?->getTimestamp() ?: 0
                    );

                if ($stale && is_file($basePath)) {
                    $disk->makeDirectory('brand-mockups/rendered/'.$kit->id);
                    $this->compose($template, $basePath, $logoPath, $outPath);
                }

                return [
                    'id' => $template->id,
                    'name' => $template->name,
                    'type' => $template->type,
                    'path' => is_file($outPath) ? $relative : '',
                ];
            })
            ->filter(fn (array $item) => $item['path'] !== '')
            ->values()
            ->all();
    }

    private function compose(BrandMockupTemplate $template, string $basePath, string $logoPath, string $outPath): void
    {
        $size = @getimagesize($basePath);
        if (! $size) {
            return;
        }
        [$width, $height] = $size;

        $corners = collect($template->corners ?? [])->map(function ($point) {
            return is_array($point) ? [(float) ($point[0] ?? 0), (float) ($point[1] ?? 0)] : null;
        })->filter()->values();

        if ($corners->count() !== 4) {
            return;
        }

        $base = 'data:image/'.(pathinfo($basePath, PATHINFO_EXTENSION) ?: 'jpeg').';base64,'.base64_encode((string) file_get_contents($basePath));
        $logoMime = pathinfo($logoPath, PATHINFO_EXTENSION) === 'png' ? 'image/png' : 'image/jpeg';
        $logo = 'data:'.$logoMime.';base64,'.base64_encode((string) file_get_contents($logoPath));
        $points = json_encode($corners->all());
        $opacity = max(10, min(100, (int) $template->opacity)) / 100;
        $blend = $template->blend_mode === 'multiply' ? 'multiply' : 'normal';

        $html = str_replace(
            ['__W__', '__H__', '__BASE__', '__LOGO__', '__POINTS__', '__OPACITY__', '__BLEND__'],
            [$width, $height, $base, $logo, $points, $opacity, $blend],
            <<<'HTML'
<!doctype html><html><head><meta charset="utf-8"><style>
*{margin:0;padding:0}html,body{width:__W__px;height:__H__px;overflow:hidden;background:#fff}
#base{position:absolute;inset:0;width:__W__px;height:__H__px;object-fit:cover}
#stage{position:absolute;left:0;top:0;transform-origin:0 0;mix-blend-mode:__BLEND__;opacity:__OPACITY__;filter:drop-shadow(3px 6px 8px rgba(0,0,0,.28))}
</style></head><body>
<img id="base" src="__BASE__" alt="">
<div id="stage"><img id="logo" src="__LOGO__" style="width:100%;height:100%;object-fit:contain;display:block" alt=""></div>
<script>
const q = __POINTS__;
function homography(src, dst) {
  const A = [], B = [];
  for (let i = 0; i < 4; i++) {
    const [x, y] = src[i], [u, v] = dst[i];
    A.push([x, y, 1, 0, 0, 0, -u*x, -u*y]); B.push(u);
    A.push([0, 0, 0, x, y, 1, -v*x, -v*y]); B.push(v);
  }
  const n = 8, M = A.map((r, i) => [...r, B[i]]);
  for (let c = 0; c < n; c++) {
    let p = c;
    for (let r = c + 1; r < n; r++) if (Math.abs(M[r][c]) > Math.abs(M[p][c])) p = r;
    [M[c], M[p]] = [M[p], M[c]];
    const div = M[c][c] || 1e-9;
    for (let j = c; j <= n; j++) M[c][j] /= div;
    for (let r = 0; r < n; r++) {
      if (r === c) continue;
      const f = M[r][c];
      for (let j = c; j <= n; j++) M[r][j] -= f * M[c][j];
    }
  }
  return M.map(r => r[n]);
}
const xs = q.map(p => p[0]), ys = q.map(p => p[1]);
const minX = Math.min(...xs), maxX = Math.max(...xs);
const minY = Math.min(...ys), maxY = Math.max(...ys);
const w = maxX - minX, h = maxY - minY;
const stage = document.getElementById('stage');
stage.style.width = w + 'px';
stage.style.height = h + 'px';
const h11 = homography([[0,0],[w,0],[w,h],[0,h]], q);
stage.style.transform = 'matrix3d(' + [
  h11[0], h11[3], 0, h11[6],
  h11[1], h11[4], 0, h11[7],
  0, 0, 1, 0,
  h11[2], h11[5], 0, 1
].join(',') + ')';
</script>
</body></html>
HTML
        );

        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $htmlPath = $dir.'/mockup-'.$template->id.'-'.$width.'.html';
        file_put_contents($htmlPath, $html);

        $chrome = config('jarist.pagespeed.chrome_path');
        if (! $chrome || ! is_file($chrome)) {
            return;
        }

        $command = escapeshellarg($chrome)
            .' --headless=new --disable-gpu --no-sandbox --hide-scrollbars --force-device-scale-factor=1'
            .' --window-size='.$width.','.$height
            .' --virtual-time-budget=2500'
            .' --screenshot='.escapeshellarg($outPath)
            .' '.escapeshellarg('file:///'.str_replace('\\', '/', $htmlPath));

        try {
            Process::timeout(90)->run($command);
        } catch (\Throwable) {
            //
        }
    }

    public function logoPath(BrandKit $kit): ?string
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
}
