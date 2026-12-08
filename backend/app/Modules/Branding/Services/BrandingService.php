<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandKit;
use App\Models\Project;

class BrandingService
{
    public function buildKitHtml(BrandKit $kit, Project $project): string
    {
        $palette = '';
        foreach ($kit->palette ?? [] as $name => $color) {
            $palette .= '<div class="swatch"><span style="background:'.e($color).'"></span><b>'.e($name).'</b><code>'.e($color).'</code></div>';
        }

        $values = implode(' · ', array_map('e', $kit->values ?? []));

        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><style>
            body{font-family:Tahoma,sans-serif;background:#F7F9F6;color:#202522;padding:40px;line-height:1.9}
            h1{font-size:32px;margin:0 0 6px} h2{margin-top:32px;border-bottom:2px solid #C7F464;padding-bottom:6px}
            .muted{color:#66706a}.swatch{display:inline-block;width:140px;margin:6px 6px 12px 0;vertical-align:top}
            .swatch span{display:block;height:64px;border-radius:12px}.swatch b{display:block;margin-top:6px}
            code{font-size:12px;color:#66706a}.card{background:#fff;border-radius:16px;padding:20px;margin:12px 0}
        </style></head><body>'
            .'<h1>'.e($kit->name).'</h1><p class="muted">'.e($project->name).' · '.e($kit->tagline ?? '').'</p>'
            .'<div class="card"><h2>جایگاه‌یابی</h2><p>'.e($kit->positioning ?? '').'</p></div>'
            .'<div class="card"><h2>لحن برند</h2><p>'.e($kit->voice ?? '').'</p></div>'
            .'<div class="card"><h2>ارزش‌ها</h2><p>'.$values.'</p></div>'
            .'<div class="card"><h2>پالت رنگ</h2>'.$palette.'</div>'
            .'<div class="card"><h2>تایپوگرافی</h2><pre>'.e(json_encode($kit->typography, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)).'</pre></div>'
            .'<div class="card"><h2>راهنمای استفاده</h2><pre>'.e(json_encode($kit->guidelines, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)).'</pre></div>'
            .'</body></html>';
    }

    public function generateLogo(Project $project, string $prompt): array
    {
        $kit = BrandKit::where('project_id', $project->id)->latest()->first();

        $palette = $kit?->palette ?? ($project->brand['palette'] ?? []);
        $colors = implode(', ', array_values($palette));

        $asset = app(MediaGenerationService::class)->generate(
            $project->organization_id,
            $project,
            null,
            'image',
            'Minimal modern logo for '.$project->name.'. '.$prompt.'. Flat vector style, clean, high contrast, no text, palette: '.$colors.'.',
        )[0] ?? null;

        if (! $asset) {
            throw new \RuntimeException('لوگو تولید نشد.');
        }

        if ($kit) {
            $variants = $kit->logo_variants ?? [];
            $variants[] = ['asset_id' => $asset->id, 'path' => $asset->disk_path, 'style' => 'generated'];
            $kit->update(['logo_variants' => $variants]);
        }

        return ['asset' => $asset, 'kit' => $kit?->fresh()];
    }

    public function generate(Project $project, string $prompt): BrandKit
    {
        $seed = crc32($project->name);
        $hue = $seed % 360;

        $palette = [
            'primary' => $this->hsl($hue, 62, 48),
            'primary_dark' => $this->hsl($hue, 62, 32),
            'accent' => $this->hsl(($hue + 38) % 360, 70, 55),
            'surface' => $this->hsl($hue, 22, 96),
            'graphite' => '#202522',
            'soft' => '#F7F9F6',
        ];

        $typography = [
            'heading' => 'Kalameh FaNum',
            'body' => 'Kalameh FaNum',
            'fallback' => 'Vazirmatn, Tahoma, sans-serif',
            'scale' => ['12', '14', '16', '20', '24', '32', '40'],
        ];

        $industry = $project->industry ?: 'کسب‌وکار';
        $audience = $project->audience ?: 'مخاطبان هدف';

        $positioning = "برای {$audience} که به دنبال راهکاری قابل اعتماد در حوزهٔ {$industry} هستند، {$project->name} تجربه‌ای شفاف، سریع و قابل اتکا ارائه می‌دهد.";
        $tagline = $this->tagline($project->name, $industry);
        $voice = 'روشن، صمیمی و بدون اغراق؛ جمله‌های کوتاه، لحن محترمانه و تمرکز بر فایدهٔ واقعی.';

        $guidelines = [
            'logo' => [
                'primary' => 'نسخهٔ افقی برای هدر و امضای دیجیتال',
                'icon' => 'نسخهٔ نماد برای آواتار و فاوآیکون',
                'mono' => 'نسخهٔ تک‌رنگ برای پس‌زمینه‌های رنگی',
            ],
            'color_usage' => [
                'primary' => 'دکمهٔ اصلی، لینک و تأکیدهای مهم',
                'accent' => 'نشانگرهای وضعیت و جزئیات جلب توجه',
                'graphite' => 'متن اصلی و پس‌زمینهٔ تیره',
                'soft' => 'پس‌زمینهٔ بخش‌ها و کارت‌ها',
            ],
            'voice_rules' => [
                'از وعدهٔ قطعی و اغراق پرهیز کنید.',
                'هر ادعا باید قابل اثبات باشد.',
                'برای هر اقدام، فایده و قدم بعدی را روشن بگویید.',
            ],
            'content_examples' => [
                'تیتر پیشنهادی: '.$tagline,
                'پیام کوتاه: '.$project->name.' — '.$tagline,
            ],
        ];

        $kit = BrandKit::updateOrCreate(
            ['project_id' => $project->id, 'status' => 'draft'],
            [
                'organization_id' => $project->organization_id,
                'name' => 'هویت برند '.$project->name,
                'tagline' => $tagline,
                'positioning' => $positioning,
                'voice' => $voice,
                'palette' => $palette,
                'typography' => $typography,
                'logo_variants' => $guidelines['logo'],
                'audience' => [
                    'primary' => $audience,
                    'needs' => ['اعتماد', 'سرعت', 'شفافیت قیمت'],
                ],
                'values' => ['شفافیت', 'کیفیت', 'احترام به وقت مخاطب'],
                'guidelines' => $guidelines,
            ],
        );

        $project->update([
            'brand' => array_merge($project->brand ?? [], [
                'palette' => $palette,
                'typography' => $typography,
                'voice' => $voice,
                'tagline' => $tagline,
            ]),
        ]);

        return $kit;
    }

    private function tagline(string $name, string $industry): string
    {
        return match (true) {
            str_contains($industry, 'فروشگاه') => 'خرید ساده، انتخاب مطمئن',
            str_contains($industry, 'کلینیک') => 'مراقبت حرفه‌ای، آرامش واقعی',
            str_contains($industry, 'آموزش') => 'یادگیری روشن، مسیر مشخص',
            default => $name.'؛ ساده، شفاف، قابل اتکا',
        };
    }

    private function hsl(int $h, int $s, int $l): string
    {
        $s /= 100;
        $l /= 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        [$r, $g, $b] = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return sprintf('#%02X%02X%02X', (int) round(($r + $m) * 255), (int) round(($g + $m) * 255), (int) round(($b + $m) * 255));
    }
}
