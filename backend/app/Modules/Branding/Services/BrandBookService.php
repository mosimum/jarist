<?php

namespace App\Modules\Branding\Services;

use App\Models\BrandKit;
use App\Models\MediaAsset;
use App\Models\Project;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BrandBookService
{
    public function __construct(private readonly BrandMockupRenderService $mockupRender) {}

    public function sections(BrandKit $kit, Project $project): array
    {
        $p = $kit->profile ?? [];
        $basic = $p['basic'] ?? [];
        $audience = $p['audience'] ?? [];
        $market = $p['market'] ?? [];
        $strategy = $p['strategy'] ?? [];
        $personality = $p['personality'] ?? [];
        $verbal = $p['verbal'] ?? [];
        $visual = $p['visual'] ?? [];
        $experience = $p['experience'] ?? [];
        $governance = $p['governance'] ?? [];
        $contact = $p['contact'] ?? [];

        $values = $strategy['values'] ?? [];
        $valueLines = collect($values)->map(fn ($value) => is_array($value)
            ? ($this->safe($value['value'] ?? '')).' — '.($this->safe($value['behavior'] ?? ''))
            : (string) $value)->filter()->implode('<br>');

        $palette = $visual['colors'] ?? [];
        $paletteHtml = collect($palette)->map(function ($color, $name) {
            return '<span class="swatch"><i style="background:'.e($color).'"></i><b>'.e((string) $name).'</b><code>'.e($color).'</code></span>';
        })->implode('');

        $fonts = $visual['fonts'] ?? [];

        return [
            ['معرفی برند', $this->safe($basic['name'] ?? $project->name).'<br><span class="muted">'.$this->safe($basic['category'] ?? '').'</span>'],
            ['داستان و منشأ برند', $this->safe($basic['origin'] ?? '')],
            ['Brand Purpose — دلیل وجودی', $this->safe($strategy['purpose'] ?? '')],
            ['Brand Vision — چشم‌انداز', $this->safe($strategy['vision'] ?? '')],
            ['Brand Mission — مأموریت', $this->safe($strategy['mission'] ?? '')],
            ['Brand Values — ارزش‌ها', $valueLines],
            ['Brand Philosophy — فلسفه', $this->safe($strategy['philosophy'] ?? '')],
            ['Brand Promise — وعده', $this->safe($strategy['promise'] ?? '')],
            ['مخاطبان هدف و پرسونا', $this->list($audience['primary'] ?? []).'<br>'.($audience['personas'][0]['name'] ?? '')],
            ['نیازها، مشکلات و انگیزه‌ها', $this->list($audience['needs'] ?? []).'<br>'.($this->safe($audience['pain_points'] ?? '')).'<br>'.$this->list($audience['buying_priorities'] ?? [])],
            ['تحلیل بازار و رقبا', ($this->safe($market['competitors'] ?? '')).'<br>'.($this->safe($market['market_gap'] ?? ''))],
            ['Brand Positioning — جایگاه‌یابی', $this->safe($strategy['positioning'] ?? '')],
            ['UVP — پیشنهاد ارزش منحصربه‌فرد', $this->safe($strategy['uvp'] ?? '')],
            ['مزیت رقابتی', $this->safe($market['competitive_advantage'] ?? '')],
            ['مزایای کاربردی و احساسی', $this->list($strategy['functional_benefits'] ?? []).'<br>'.$this->list($strategy['emotional_benefits'] ?? [])],
            ['Brand Archetype — کهن‌الگو', $this->archetype($personality['archetype'] ?? [])],
            ['Brand Personality — شخصیت', $this->list($personality['attributes'] ?? [])],
            ['ویژگی‌ها و رفتارهای برند', $this->list($personality['feelings'] ?? []).'<br>'.($this->safe($personality['human'] ?? ''))],
            ['Brand Voice — صدای برند', $this->safe($verbal['voice'] ?? '')],
            ['Tone of Voice — لحن', $this->safe($verbal['tone'] ?? '')],
            ['Brand Story — داستان برند', $this->safe($verbal['story'] ?? '')],
            ['Core Brand Message — پیام اصلی', $this->safe($verbal['core_message'] ?? '')],
            ['Messaging Pillars — ستون‌های پیام', $this->list($verbal['messaging_pillars'] ?? [])],
            ['Tagline — شعار', $this->safe($verbal['tagline'] ?? '')],
            ['واژگان برند', $this->list($verbal['words_to_use'] ?? []).'<br>'.$this->list($verbal['words_to_avoid'] ?? [])],
            ['Logo Guidelines — لوگو', $this->logo($this->safe($visual['logo_status'] ?? ''), $this->safe($governance['logo_rules'] ?? ''))],
            ['Color Palette — پالت رنگ', '<div class="palette">'.$paletteHtml.'</div>'],
            ['Typography — تایپوگرافی', $this->typography($fonts)],
            ['Image Style — سبک تصویر', $this->list($visual['imagery'] ?? [])],
            ['Graphic Elements — عناصر گرافیکی', $this->safe($visual['graphic_elements'] ?? '')],
            ['Visual Guidelines — بایدها و نبایدها', $this->list($visual['styles'] ?? []).'<br>'.($this->safe($visual['avoid_colors'] ?? ''))],
            ['Customer Experience — تجربهٔ مشتری', $this->safe($experience['first_impression'] ?? '')],
            ['Customer Journey & Touchpoints', $this->safe($experience['purchase_experience'] ?? '')],
            ['Communication Guidelines — ارتباطات', $this->list($experience['channels'] ?? []).'<br>'.implode('، ', $experience['complaint_handling'] ?? [])],
            ['اطلاعات تماس و شبکه‌های اجتماعی', $this->contactBlock($contact)],
            ['Brand Governance — حاکمیت برند', $this->list(array_filter([
                $governance['logo_rules'] ?? null,
                $governance['color_rules'] ?? null,
                $governance['voice_rules'] ?? null,
            ])).'<br><span class="muted">نسخه '.$kit->version.' — '.($governance['last_updated'] ?? now()->toDateString()).'</span>'],
        ];
    }

    public function renderHtml(BrandKit $kit, Project $project): string
    {
        $c = $this->context($kit, $project);
        $pages = $this->pages($c);
        $total = count($pages) + 3; // cover + toc + pages + back cover

        $content = '';
        foreach ($pages as $index => $page) {
            $number = $index + 3;
            $content .= $this->pageShell($c, $page, $number, $total);
        }

        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.e($c['name']).' — Brand Book</title><style>'
            .$this->css($c)
            .'</style></head><body>'
            .$this->cover($c)
            .$this->tocPage($c, $pages, $total)
            .$content
            .$this->backCover($c, $total)
            .'</body></html>';
    }

    public function exportPdf(BrandKit $kit, Project $project): ?string
    {
        $html = $this->renderHtml($kit, $project);
        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $htmlPath = $dir.'/brand-'.$kit->id.'-'.(string) \Illuminate\Support\Str::ulid().'.html';
        $pdfPath = preg_replace('/\.html$/', '.pdf', $htmlPath);
        file_put_contents($htmlPath, $html);

        $chrome = config('jarist.pagespeed.chrome_path', 'C:/Program Files/Google/Chrome/Application/chrome.exe');
        if (! is_file($chrome)) {
            @unlink($htmlPath);

            return null;
        }

        $command = escapeshellarg($chrome).' --headless=new --disable-gpu --no-sandbox --no-pdf-header-footer --print-to-pdf='.escapeshellarg($pdfPath).' '.escapeshellarg('file:///'.str_replace('\\', '/', $htmlPath));
        Process::timeout(120)->run($command);
        @unlink($htmlPath);

        if (! is_file($pdfPath)) {
            return null;
        }

        $cmykPath = preg_replace('/\.pdf$/', '-cmyk.pdf', $pdfPath);
        $gs = config('jarist.pdf.ghostscript_path', 'C:/Program Files/gs/gs10.08.0/bin/gswin64c.exe');
        if (is_file($gs)) {
            $convert = escapeshellarg($gs).' -dSAFER -dBATCH -dNOPAUSE -sDEVICE=pdfwrite -dProcessColorModel=/DeviceCMYK -sColorConversionStrategy=CMYK -sOutputFile='.escapeshellarg($cmykPath).' '.escapeshellarg($pdfPath);
            Process::timeout(120)->run($convert);
            if (is_file($cmykPath)) {
                @unlink($pdfPath);

                return $cmykPath;
            }
        }

        return $pdfPath;
    }

    /** @return array<string,mixed> */
    private function context(BrandKit $kit, Project $project): array
    {
        $p = $kit->profile ?? [];
        $basic = $p['basic'] ?? [];
        $audience = $p['audience'] ?? [];
        $market = $p['market'] ?? [];
        $strategy = $p['strategy'] ?? [];
        $personality = $p['personality'] ?? [];
        $verbal = $p['verbal'] ?? [];
        $visual = $p['visual'] ?? [];
        $experience = $p['experience'] ?? [];
        $governance = $p['governance'] ?? [];
        $contact = $p['contact'] ?? [];

        $palette = (array) ($kit->palette ?: ($visual['colors'] ?? []));
        $primary = $this->validHex($palette['primary'] ?? null) ?: '#193E34';
        $accent = $this->validHex($palette['accent'] ?? null) ?: '#D6A13A';
        $dark = $this->validHex($palette['primary_dark'] ?? null) ?: '#282B27';
        $surface = $this->validHex($palette['surface'] ?? null) ?: '#F5F0E6';

        $name = trim((string) ($basic['name'] ?? $kit->name ?? $project->name));
        $tagline = trim((string) ($kit->tagline ?? $verbal['tagline'] ?? ''));
        $products = $this->splitItems((string) ($basic['products'] ?? ''));

        $values = [];
        foreach ((array) ($strategy['values'] ?? []) as $value) {
            if (is_array($value)) {
                $values[] = ['value' => (string) ($value['value'] ?? ''), 'behavior' => (string) ($value['behavior'] ?? '')];
            } elseif (is_scalar($value)) {
                $values[] = ['value' => (string) $value, 'behavior' => ''];
            }
        }

        $personas = [];
        foreach ((array) ($audience['personas'] ?? []) as $persona) {
            if (is_array($persona)) {
                $personas[] = ['name' => (string) ($persona['name'] ?? ''), 'need' => (string) ($persona['need'] ?? '')];
            }
        }

        $realMockups = [];
        try {
            foreach (array_slice($this->mockupRender->render($kit), 0, 4) as $mockup) {
                $disk = Storage::disk('public');
                if ($mockup['path'] && $disk->exists($mockup['path'])) {
                    $realMockups[] = [
                        'name' => $mockup['name'],
                        'type' => $mockup['type'],
                        'src' => $this->downscaledDataUri($disk->path($mockup['path']), 900),
                    ];
                }
            }
        } catch (\Throwable) {
            $realMockups = [];
        }

        return [
            'kit' => $kit,
            'project' => $project,
            'name' => $name,
            'tagline' => $tagline,
            'category' => trim((string) ($basic['category'] ?? '')),
            'origin' => trim((string) ($basic['origin'] ?? '')),
            'products' => $products,
            'audience' => $audience,
            'market' => $market,
            'strategy' => $strategy,
            'personality' => $personality,
            'verbal' => $verbal,
            'visual' => $visual,
            'experience' => $experience,
            'governance' => $governance,
            'contact' => $contact,
            'values' => $values,
            'personas' => $personas,
            'primary' => $primary,
            'accent' => $accent,
            'dark' => $dark,
            'surface' => $surface,
            'paper' => '#F5F0E6',
            'ink' => '#282B27',
            'onPrimary' => $this->onColor($primary),
            'logo' => $this->logoDataUri($kit),
            'mockup' => $this->mockupDataUri($kit),
            'realMockups' => $realMockups,
            'version' => (int) $kit->version,
            'date' => $this->persianDate(),
        ];
    }

    /** @return list<array<string,string>> */
    private function pages(array $c): array
    {
        return [
            $this->pageAtGlance($c),
            $this->pageStory($c),
            $this->pagePurpose($c),
            $this->pagePositioning($c),
            $this->pageAudience($c),
            $this->pageValues($c),
            $this->pageArchitecture($c),
            $this->pageVoice($c),
            $this->pageMessages($c),
            $this->pageLogo($c),
            $this->pageLogoConstruction($c),
            $this->pageLogoVariants($c),
            $this->pageLogoMisuse($c),
            $this->pagePalette($c),
            $this->pageContrast($c),
            $this->pageTypography($c),
            $this->pageLayout($c),
            $this->pagePattern($c),
            $this->pagePhotography($c),
            $this->pagePackaging($c),
            $this->pageStationery($c),
            $this->pageObjects($c),
            $this->pageSocial($c),
            $this->pageWeb($c),
            $this->pageMotion($c),
            $this->pageAccessibility($c),
            $this->pageAssets($c),
            $this->pageAiRules($c),
            $this->pageTokens($c),
            $this->pageContact($c),
        ];
    }

    private function pageShell(array $c, array $page, int $number, int $total): string
    {
        $note = $page['note'] ?? '';

        return '<article class="sheet '.(($page['tone'] ?? '') === 'dark' ? 'dark' : '').'">'
            .'<header class="sheet-head"><div class="eyebrow"><span class="dot"></span>'.$page['eyebrow'].'</div><div class="page-index">'.$this->fa(str_pad((string) $number, 2, '0', STR_PAD_LEFT)).' / '.$this->fa((string) $total).'</div></header>'
            .'<h2>'.$page['title'].'</h2>'
            .'<p class="sub">'.$page['sub'].'</p>'
            .'<div class="body">'.$page['body'].'</div>'
            .($note !== '' ? '<div class="note">'.$note.'</div>' : '')
            .'<footer class="sheet-foot"><span class="foot-brand"><span class="mark">✦</span> '.e($c['name']).'</span><span>راهنمای هویت برند · Brand Guidelines</span><span class="foot-num">'.$this->fa(str_pad((string) $number, 2, '0', STR_PAD_LEFT)).'</span></footer>'
            .'</article>';
    }

    private function cover(array $c): string
    {
        $visual = '<div class="cover-visual pattern">'
            .($c['logo'] ? '<img class="cover-watermark" src="'.$c['logo'].'" alt="">' : '')
            .'<div class="cover-orbit"></div><div class="cover-orbit small"></div>'
            .'</div>';

        return '<article class="sheet cover">'.$visual.'<div class="cover-panel">'
            .'<div class="cover-top"><span class="chip">BRAND GUIDELINES</span><span class="edition">نسخه '.$this->fa((string) $c['version']).' / '.e($c['date']).'</span></div>'
            .'<div class="cover-main">'
            .($c['logo'] ? '<div class="cover-logo"><img src="'.$c['logo'].'" alt=""></div>' : '')
            .'<div class="cover-name">'.e($c['name']).'</div>'
            .($c['tagline'] !== '' ? '<div class="cover-tagline">'.e($c['tagline']).'</div>' : '')
            .'<div class="cover-rule"></div>'
            .'<div class="cover-desc">'.e($c['strategy']['purpose'] ?? $c['category']).'</div>'
            .'</div>'
            .'<div class="cover-bottom"><span>BRAND BOOK / MASTER GUIDE</span><span>تهیه‌شده با جاریست</span></div>'
            .'</div></article>';
    }

    private function tocPage(array $c, array $pages, int $total): string
    {
        $rows = '';
        foreach ($pages as $index => $page) {
            $num = $index + 3;
            $rows .= '<li><span>'.$this->fa(str_pad((string) $num, 2, '0', STR_PAD_LEFT)).'</span>'.$page['title'].'</li>';
        }

        return '<article class="sheet"><header class="sheet-head"><div class="eyebrow"><span class="dot"></span>راهنمای سند</div><div class="page-index">'.$this->fa('02').' / '.$this->fa((string) $total).'</div></header>'
            .'<h2>این کتاب را چطور استفاده کنیم؟</h2>'
            .'<p class="sub">این سند مرجع واحد تصمیم‌گیری برای طراحی، محتوا، بسته‌بندی و تجربهٔ برند است.</p>'
            .'<div class="body"><div class="two-col toc-layout">'
            .'<div><h3>هدف سند</h3><p>برندبوک فقط نمایش لوگو و رنگ نیست؛ مجموعه‌ای از تصمیم‌های راهبردی و قواعد اجرایی است که کمک می‌کند برند در هر نقطهٔ تماس، قابل‌شناسایی و قابل‌اعتماد بماند.</p>'
            .'<h3>مخاطب سند</h3><p>مدیر برند، طراح گرافیک، طراح سایت، تولیدکنندهٔ محتوا، عکاس و تیم توسعهٔ محصول.</p>'
            .'<h3>قاعدهٔ اول</h3><p>هر خروجی جدید باید با شخصیت برند، خوانایی فارسی و قواعد هویت بصری سازگار باشد. در تعارض میان زیبایی و خوانایی، خوانایی اولویت دارد.</p></div>'
            .'<div class="toc-card"><div class="toc-title">فهرست فصل‌ها</div><ul class="toc">'.$rows.'</ul>'
            .'<div class="doc-meta"><span>نسخه</span><b>'.$this->fa((string) $c['version']).'</b><span>تاریخ</span><b>'.e($c['date']).'</b><span>تهیه</span><b>جاریست / Jarist</b></div></div>'
            .'</div></div>'
            .'<footer class="sheet-foot"><span class="foot-brand"><span class="mark">✦</span> '.e($c['name']).'</span><span>راهنمای هویت برند · Brand Guidelines</span><span class="foot-num">'.$this->fa('02').'</span></footer>'
            .'</article>';
    }

    private function pageAtGlance(array $c): array
    {
        $facts = [
            ['دسته', $c['category'] ?: 'کسب‌وکار'],
            ['مخاطب اصلی', $this->firstOf($c['audience']['primary'] ?? []) ?: 'مشتری نهایی'],
            ['ارزش‌های کلیدی', $this->join(array_column($c['values'], 'value'), '، ') ?: 'کیفیت، اعتماد'],
            ['شخصیت', $this->join($c['personality']['attributes'] ?? [], '، ') ?: 'ساده و قابل‌اعتماد'],
            ['لحن', $c['verbal']['tone'] ?? 'صمیمی و روشن'],
            ['وعده', $c['strategy']['promise'] ?? ''],
        ];
        $factsHtml = '';
        foreach ($facts as [$label, $value]) {
            if ($value !== '') {
                $factsHtml .= '<div><span>'.$label.'</span><b>'.e($value).'</b></div>';
            }
        }
        $cards = [
            ['01', 'ریشه', $this->shorten($c['origin'] ?: ($c['verbal']['story'] ?? ''), 150)],
            ['02', 'امروز', $c['strategy']['positioning'] ?? ''],
            ['03', 'فردا', $c['strategy']['vision'] ?? ''],
        ];
        $cardsHtml = '';
        foreach ($cards as [$no, $title, $text]) {
            $cardsHtml .= '<div class="mini-card"><span class="card-no">'.$no.'</span><h3>'.$title.'</h3><p>'.e($this->shorten($text, 160)).'</p></div>';
        }

        return [
            'eyebrow' => 'نمای کلی برند',
            'title' => e($c['name']).' در یک نگاه',
            'sub' => 'یک برند ایرانی با ریشه، لحن و تجربهٔ مشخص؛ این صفحه خلاصهٔ تصمیم‌های اصلی است.',
            'body' => '<div class="snapshot"><div class="snapshot-main">'.($c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<div class="snapshot-mark">✦</div>').'<div class="snapshot-title">'.e($c['name']).'</div>'.($c['tagline'] !== '' ? '<div class="snapshot-tag">'.e($c['tagline']).'</div>' : '').'</div>'
                .'<div class="facts">'.$factsHtml.'</div></div>'
                .'<div class="mini-cards">'.$cardsHtml.'</div>',
        ];
    }

    private function pageStory(array $c): array
    {
        $story = $c['origin'] ?: ($c['verbal']['story'] ?? '');
        $belief = $c['strategy']['philosophy'] ?? $c['strategy']['promise'] ?? '';

        return [
            'eyebrow' => 'راهبرد برند',
            'title' => 'داستان برند',
            'sub' => 'از ایدهٔ اولیه تا لحظه‌ای که مشتری تجربه‌اش می‌کند.',
            'body' => '<div class="two-col story"><div class="story-copy"><p class="lead">'.e($this->shorten($story, 120)).'</p><p>'.e($this->restAfter($story, 120)).'</p>'
                .'<p>این روایت، مرجع تصمیم‌های بعدی است: هر پیام، تصویر و محصول باید همین مسیر را تقویت کند.</p></div>'
                .'<div class="quote-panel">'.($belief !== '' ? '<span>BRAND BELIEF</span><strong>'.e($this->shorten($belief, 220)).'</strong><i>— تیم برند '.e($c['name']).'</i>' : '<span>BRAND BELIEF</span><strong>'.e($c['name']).'</strong>').'</div></div>',
        ];
    }

    private function pagePurpose(array $c): array
    {
        $rows = [
            ['چرایی', 'WHY', $c['strategy']['purpose'] ?? ''],
            ['چشم‌انداز', 'VISION', $c['strategy']['vision'] ?? ''],
            ['مأموریت', 'MISSION', $c['strategy']['mission'] ?? ''],
        ];
        $html = '';
        foreach ($rows as [$fa, $en, $text]) {
            $html .= '<div class="stack-row"><div class="stack-label"><b>'.$fa.'</b><span>'.$en.'</span></div><div><h3>'.e($this->shorten($text, 150)).'</h3><p>'.e($this->restAfter($text, 150)).'</p></div></div>';
        }

        return [
            'eyebrow' => 'راهبرد برند',
            'title' => 'چرایی، چشم‌انداز و مأموریت',
            'sub' => 'سه لایهٔ روشن برای هم‌جهت نگه‌داشتن تصمیم‌های محصول و ارتباطات.',
            'body' => '<div class="purpose-stack">'.$html.'</div>',
            'note' => $c['strategy']['promise'] ? '<b>وعدهٔ برند:</b> '.e($c['strategy']['promise']) : '',
        ];
    }

    private function pagePositioning(array $c): array
    {
        $statement = $c['strategy']['positioning_statement'] ?? $c['strategy']['positioning'] ?? '';
        $cells = [
            ['حرف اصلی', $c['strategy']['uvp'] ?? ''],
            ['تمایز', $c['market']['differentiation'] ?? $c['market']['competitive_advantage'] ?? ''],
            ['بازار', $c['market']['market_gap'] ?? ''],
            ['رقبا', $c['market']['competitors'] ?? ''],
        ];
        $grid = '';
        foreach ($cells as [$label, $value]) {
            if ($value !== '') {
                $grid .= '<div class="cell"><span>'.$label.'</span><b>'.e($this->shorten($value, 110)).'</b></div>';
            }
        }
        $avoid = array_values(array_filter((array) ($c['verbal']['words_to_avoid'] ?? [])));

        return [
            'eyebrow' => 'راهبرد برند',
            'title' => 'جایگاه‌یابی و تمایز',
            'sub' => 'برند در نقطهٔ تلاقی نیاز مشتری و توان واقعی کسب‌وکار می‌ایستد.',
            'body' => '<div class="position-panel"><span>POSITIONING</span><p>'.e($this->shorten($statement, 260)).'</p></div>'
                .'<div class="position-grid">'.$grid.'</div>'
                .($avoid !== [] ? '<div class="avoid-row"><span>از این واژه‌ها استفاده نکنید:</span>'.implode('', array_map(fn ($w) => '<i>'.e((string) $w).'</i>', $avoid)).'</div>' : ''),
        ];
    }

    private function pageAudience(array $c): array
    {
        $personas = $c['personas'];
        if ($personas === []) {
            foreach (array_slice((array) ($c['audience']['primary'] ?? []), 0, 3) as $i => $name) {
                $personas[] = ['name' => (string) $name, 'need' => ''];
            }
        }
        $cards = '';
        foreach (array_slice($personas, 0, 3) as $i => $persona) {
            $cards .= '<div class="persona"><div class="persona-top"><span>پرسونا '.$this->fa((string) ($i + 1)).'</span><b>'.e($persona['name'] ?: 'مخاطب اصلی').'</b></div>'
                .'<p>'.e($this->shorten($persona['need'] ?: ($c['audience']['pain_points'] ?? ''), 180)).'</p>'
                .'<div class="persona-need"><b>چه می‌خواهد؟</b><span>'.e($this->firstOf($c['audience']['needs'] ?? []) ?: 'تجربهٔ قابل‌اعتماد').'</span></div></div>';
        }

        return [
            'eyebrow' => 'راهبرد برند',
            'title' => 'مخاطبان اصلی',
            'sub' => 'مخاطب را با نیاز و رفتار تعریف می‌کنیم، نه فقط سن و جنسیت.',
            'body' => '<div class="persona-grid">'.$cards.'</div>',
            'note' => $c['audience']['pain_points'] ? '<b>درد اصلی:</b> '.e($c['audience']['pain_points']) : '',
        ];
    }

    private function pageValues(array $c): array
    {
        $values = $c['values'];
        if ($values === []) {
            $values = [['value' => 'کیفیت', 'behavior' => ''], ['value' => 'اعتماد', 'behavior' => ''], ['value' => 'سادگی', 'behavior' => '']];
        }
        $cards = '';
        foreach (array_slice($values, 0, 4) as $i => $value) {
            $cards .= '<div class="value-card"><span>'.$this->fa((string) ($i + 1)).'</span><h3>'.e($value['value']).'</h3><p>'.e($this->shorten($value['behavior'], 130)).'</p><em>رفتار قابل مشاهده در تصمیم‌های روزمره</em></div>';
        }
        $chips = '';
        foreach ((array) ($c['personality']['attributes'] ?? []) as $attribute) {
            $chips .= '<span>'.e((string) $attribute).'</span>';
        }
        $boundaries = (array) ($c['personality']['boundaries'] ?? []);

        return [
            'eyebrow' => 'راهبرد برند',
            'title' => 'ارزش‌ها و شخصیت',
            'sub' => 'ارزش‌ها باید در رفتار و خروجی دیده شوند؛ نه فقط در فهرست واژه‌ها.',
            'body' => '<div class="values-grid">'.$cards.'</div>'
                .($chips !== '' ? '<div class="chips">'.$chips.'</div>' : '')
                .'<div class="two-col sliders"><div><span>شخصیت انسانی</span><b>'.e($c['personality']['human'] ?? '').'</b></div><div><span>مرزها</span><b>'.e($this->join($boundaries, '، ')).'</b></div></div>',
        ];
    }

    private function pageArchitecture(array $c): array
    {
        $products = array_slice($c['products'], 0, 3);
        if ($products === []) {
            $products = ['محصول اصلی', 'خدمت مکمل', 'تجربهٔ برند'];
        }
        $branches = '';
        foreach ($products as $product) {
            $branches .= '<div>'.e($this->shorten($product, 40)).'<small>خط محصول</small></div>';
        }

        return [
            'eyebrow' => 'راهبرد برند',
            'title' => 'معماری برند و نام‌گذاری',
            'sub' => 'نام مادر ثابت است؛ نام هر محصول، شخصیت و منشأ آن را معرفی می‌کند.',
            'body' => '<div class="architecture"><div class="arch-root">'.e($c['name']).'<small>BRAND ROOT</small></div><div class="arch-branch">'.$branches.'</div>'
                .'<div class="naming-formula"><span>فرمول نام‌گذاری</span><b>'.e($c['name']).' + ویژگی محصول</b><span>مثال: '.e($products[0]).'</span></div></div>',
            'note' => 'همهٔ خطوط محصول باید از لوگو، پالت و لحن واحد استفاده کنند تا برند مادر تقویت شود.',
        ];
    }

    private function pageVoice(array $c): array
    {
        $use = array_values(array_filter((array) ($c['verbal']['words_to_use'] ?? [])));
        $avoid = array_values(array_filter((array) ($c['verbal']['words_to_avoid'] ?? [])));
        $do = $c['verbal']['voice'] ?? 'ساده و روشن';
        $tone = $c['verbal']['tone'] ?? 'صمیمی و محترم';

        return [
            'eyebrow' => 'هویت کلامی',
            'title' => 'صدای برند',
            'sub' => 'برند با لحنی حرف می‌زند که مشتری همان لحظه می‌فهمد.',
            'body' => '<div class="voice-matrix">'
                .'<div class="voice-row"><b>صدا</b><p>'.e($do).'</p><div class="voice-do">✓ جمله‌های کوتاه، روشن و بدون ادعای اضافه</div><div class="voice-dont">✕ اصطلاحات پیچیده و جمله‌های طولانی</div></div>'
                .'<div class="voice-row"><b>لحن</b><p>'.e($tone).'</p><div class="voice-do">✓ احترام و صمیمیت هم‌زمان</div><div class="voice-dont">✕ شوخی بی‌ربط یا رسمیت خشک</div></div>'
                .'</div>'
                .'<div class="two-col wordbanks"><div><span>واژه‌های مجاز</span><div class="wordbank">'.implode('', array_map(fn ($w) => '<i>'.e((string) $w).'</i>', $use)).'</div></div>'
                .'<div><span>واژه‌های ممنوع</span><div class="wordbank avoid">'.implode('', array_map(fn ($w) => '<i>'.e((string) $w).'</i>', $avoid)).'</div></div></div>',
        ];
    }

    private function pageMessages(array $c): array
    {
        $pillars = (array) ($c['verbal']['messaging_pillars'] ?? []);
        $cards = '';
        foreach (array_slice($pillars, 0, 3) as $i => $pillar) {
            $cards .= '<div><span>پیام '.$this->fa((string) ($i + 1)).'</span><b>'.e((string) $pillar).'</b></div>';
        }
        $core = $c['verbal']['core_message'] ?? $c['strategy']['promise'] ?? '';

        return [
            'eyebrow' => 'هویت کلامی',
            'title' => 'پیام‌های کلیدی و شعار',
            'sub' => 'پیام مادر ثابت است؛ پیام‌های کمپین متناسب با موقعیت تغییر می‌کنند.',
            'body' => '<div class="message-hero"><span>CORE MESSAGE</span><strong>'.e($this->shorten($core, 120)).'</strong><small>'.e($c['tagline'] ?: $c['name']).'</small></div>'
                .'<div class="message-grid">'.$cards.'</div>',
            'note' => $c['tagline'] ? '<b>شعار اصلی:</b> '.e($c['tagline']) : '',
        ];
    }

    private function pageLogo(array $c): array
    {
        $rules = [
            ['نماد', $c['visual']['logo_status'] ?? 'نشانهٔ ساده و قابل‌کوچک‌شدن'],
            ['پالت', 'فقط رنگ‌های اصلی و مکمل برند'],
            ['حس کلی', $this->join((array) ($c['personality']['attributes'] ?? []), '، ') ?: 'ساده و متمایز'],
        ];
        $rationale = '';
        foreach ($rules as [$title, $text]) {
            $rationale .= '<div><b>'.$title.'</b><p>'.e($this->shorten($text, 100)).'</p></div>';
        }

        return [
            'eyebrow' => 'هویت بصری / لوگو',
            'title' => 'نظام لوگو',
            'sub' => 'لوگو باید ساده، متوازن و قابل‌استفاده در همهٔ اندازه‌ها باشد.',
            'body' => '<div class="logo-stage">'.($c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<div class="logo-fallback">'.e($c['name']).'</div>').'</div>'
                .'<div class="logo-rationale">'.$rationale.'</div>',
        ];
    }

    private function pageLogoConstruction(array $c): array
    {
        return [
            'eyebrow' => 'هویت بصری / لوگو',
            'title' => 'ساختار، شبکه و حریم امن',
            'sub' => 'لوگو باید نفس بکشد؛ هیچ متن یا عنصر بصری نباید وارد حریم محافظ آن شود.',
            'body' => '<div class="grid-diagram"><div class="safe-zone"><span class="measure top">X</span><span class="measure right">X</span><span class="measure bottom">X</span><span class="measure left">X</span>'
                .($c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<b>'.e($c['name']).'</b>').'</div>'
                .'<div class="grid-rules"><h3>قواعد ساخت</h3><ul><li>حریم امن حداقل برابر ارتفاع نشانه در هر طرف.</li><li>حداقل اندازه در چاپ: ۱۲ میلی‌متر.</li><li>حداقل اندازه در دیجیتال: ۲۴ پیکسل.</li><li>لوگو روی پس‌زمینهٔ شلوغ قرار نگیرد.</li></ul>'
                .'<div class="spec-row"><div><span>نسخه</span><b>اصلی</b></div><div><span>فرمت</span><b>SVG / PNG</b></div><div><span>چاپ</span><b>۳۰۰ dpi</b></div></div></div></div>',
        ];
    }

    private function pageLogoVariants(array $c): array
    {
        $logo = $c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<b>'.e($c['name']).'</b>';

        return [
            'eyebrow' => 'هویت بصری / لوگو',
            'title' => 'نسخه‌ها و اندازه‌های مجاز',
            'sub' => 'نسخهٔ درست را با توجه به اندازه، زمینه و رسانه انتخاب کنید.',
            'body' => '<div class="variants"><div class="variant on-cream">'.$logo.'<small>روی کاغذ کرم</small></div>'
                .'<div class="variant on-brand">'.$logo.'<small>روی رنگ برند</small></div>'
                .'<div class="variant on-white mono">'.$logo.'<small>تک‌رنگ</small></div>'
                .'<div class="variant on-dark invert">'.$logo.'<small>روی پس‌زمینهٔ تیره</small></div></div>'
                .'<div class="spec-table"><div><span>کاربرد</span><span>حداقل اندازه</span><span>نسخه</span></div>'
                .'<div><span>چاپ اداری</span><span>۱۸ میلی‌متر</span><span>اصلی</span></div><div><span>سوشال</span><span>۴۸ پیکسل</span><span>مربعی</span></div><div><span>آیکن</span><span>۲۴ پیکسل</span><span>فقط نشانه</span></div></div>',
        ];
    }

    private function pageLogoMisuse(array $c): array
    {
        $logo = $c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<b>'.e($c['name']).'</b>';

        return [
            'eyebrow' => 'هویت بصری / لوگو',
            'title' => 'استفاده‌های نادرست',
            'sub' => 'هر تغییری که ساختار، خوانایی یا شخصیت نشان را تضعیف کند، غیرمجاز است.',
            'body' => '<div class="misuse-grid">'
                .'<div class="misuse"><div class="bad-logo squeezed">'.$logo.'</div><b>کشیده‌شدن</b><small>نسبت‌ها تغییر نکند.</small></div>'
                .'<div class="misuse"><div class="bad-logo rotated">'.$logo.'</div><b>چرخش</b><small>لوگو زاویه نمی‌گیرد.</small></div>'
                .'<div class="misuse"><div class="bad-logo tinted">'.$logo.'</div><b>رنگ غیرمجاز</b><small>فقط پالت برند.</small></div>'
                .'<div class="misuse"><div class="bad-logo busy">'.$logo.'</div><b>پس‌زمینهٔ شلوغ</b><small>خوانایی حفظ شود.</small></div>'
                .'<div class="misuse"><div class="bad-logo shadowed">'.$logo.'</div><b>سایه و افکت</b><small>بدون افکت اضافه.</small></div>'
                .'<div class="misuse"><div class="bad-logo crowded">'.$logo.'</div><b>حریم امن</b><small>فضای خالی حفظ شود.</small></div>'
                .'</div>',
        ];
    }

    private function pagePalette(array $c): array
    {
        $roles = [
            'primary' => 'رنگ اصلی برند',
            'accent' => 'رنگ مکمل / تأکید',
            'primary_dark' => 'تیرهٔ متن و کنتراست',
            'graphite' => 'متن و عناصر خنثی',
            'surface' => 'پس‌زمینهٔ روشن',
            'soft' => 'سطح نرم',
        ];
        $colors = [];
        foreach ([
            $c['primary'], $c['accent'], $c['dark'], '#282B27', $c['surface'], $c['paper'],
        ] as $hex) {
            if ($this->validHex($hex)) {
                $colors[$hex] = true;
            }
        }
        $colors = array_keys($colors);
        $names = ['رنگ اصلی', 'رنگ مکمل', 'تیره', 'متن', 'سطح', 'کاغذ'];
        $swatches = '';
        foreach (array_slice($colors, 0, 6) as $i => $hex) {
            $swatches .= '<div class="swatch" style="background:'.$hex.';color:'.$this->onColor($hex).'"><b>'.$names[$i].'</b><strong>'.$hex.'</strong><small>'.($roles[array_keys($roles)[$i] ?? 'primary'] ?? '').'</small></div>';
        }

        return [
            'eyebrow' => 'هویت بصری / رنگ',
            'title' => 'پالت رنگ اصلی',
            'sub' => 'رنگ‌ها از جنس برند می‌آیند؛ کاربردشان باید هدفمند و محدود باشد.',
            'body' => '<div class="palette-grid">'.$swatches.'</div>'
                .'<div class="color-ratio"><div style="display:flex;height:9mm;border-radius:99px;overflow:hidden"><i style="flex:60;background:'.$c['primary'].'"></i><i style="flex:25;background:'.$c['accent'].'"></i><i style="flex:15;background:'.$c['dark'].'"></i></div>'
                .'<p>نسبت پیشنهادی: ۶۰٪ رنگ اصلی، ۲۵٪ مکمل، ۱۵٪ تیره / خنثی. رنگ تزئینی جای خوانایی را نگیرد.</p></div>',
        ];
    }

    private function pageContrast(array $c): array
    {
        $pairs = [
            ['متن تیره روی کاغذ', '#282B27', $c['paper']],
            ['سفید روی رنگ اصلی', '#FFFFFF', $c['primary']],
            ['متن تیره روی رنگ مکمل', '#282B27', $c['accent']],
            ['سفید روی رنگ تیره', '#FFFFFF', $c['dark']],
        ];
        $cells = '';
        foreach ($pairs as [$label, $fg, $bg]) {
            $ratio = $this->contrast($fg, $bg);
            $grade = $ratio >= 7 ? 'AAA' : ($ratio >= 4.5 ? 'AA' : 'کم');
            $cells .= '<div class="contrast-pair" style="background:'.$bg.';color:'.$fg.'"><span>'.$label.'</span><b>'.$this->fa(number_format($ratio, 1)).' : ۱</b><small>'.$grade.'</small></div>';
        }

        return [
            'eyebrow' => 'هویت بصری / رنگ',
            'title' => 'قواعد رنگ و کنتراست',
            'sub' => 'رنگ تزئینی نباید جایگزین خوانایی اطلاعات شود.',
            'body' => '<div class="contrast-grid">'.$cells.'</div>'
                .'<div class="note inline"><b>قاعده:</b> برای متن‌های کوچک حداقل کنتراست ۴.۵:۱ و برای تیترهای بزرگ ۳:۱ رعایت شود.</div>',
        ];
    }

    private function pageTypography(array $c): array
    {
        return [
            'eyebrow' => 'هویت بصری / تایپوگرافی',
            'title' => 'تایپوگرافی فارسی و لاتین',
            'sub' => 'فارسی در اولویت است؛ لاتین مکمل اطلاعات فنی و کاربردهای بین‌المللی است.',
            'body' => '<div class="type-specimen"><div class="type-fa"><span>فونت پیشنهادی فارسی</span><strong>'.e($c['name']).'</strong><p>Kalameh FaNum</p><small>خوانا، انسانی و مناسب چاپ</small></div>'
                .'<div class="type-latin"><span>فونت مکمل لاتین</span><strong>Inter</strong><p>ABCDEFGHIJKLMNOPQRSTUVWXYZ</p><small>اعداد و اطلاعات فنی</small></div></div>'
                .'<div class="type-scale"><div><span>تیتر اصلی / ۴۰–۶۰</span><b class="display-type">'.e($c['tagline'] ?: $c['name']).'</b></div>'
                .'<div><span>تیتر بخش / ۲۴–۳۲</span><b class="h1-type">'.e($c['strategy']['positioning'] ?? $c['name']).'</b></div>'
                .'<div><span>متن / ۱۰–۱۲</span><p>'.e($this->shorten($c['strategy']['purpose'] ?? '', 120)).'</p></div></div>',
        ];
    }

    private function pageLayout(array $c): array
    {
        $grid = '';
        for ($i = 0; $i < 12; $i++) {
            $grid .= '<i></i>';
        }

        return [
            'eyebrow' => 'هویت بصری / چیدمان',
            'title' => 'شبکه، فاصله‌گذاری و ترکیب‌بندی',
            'sub' => 'چیدمان خلوت و منظم؛ محتوای فارسی از راست به چپ خوانده می‌شود.',
            'body' => '<div class="layout-demo"><div class="layout-head"><span>گرید ۱۲ ستونه</span><span>حاشیه ۱۶mm</span></div><div class="grid-12">'.$grid.'</div>'
                .'<div class="layout-examples"><div class="layout-box hero-layout"><span>هیرو</span><b>یک پیام، یک تصویر</b><small>تیتر + زیرتیتر + دکمه</small></div>'
                .'<div class="layout-box"><span>کارت</span><b>محصول</b><small>تصویر + نام + قیمت</small></div>'
                .'<div class="layout-box card-layout"><span>بخش</span><b>محتوا</b><small>تیتر + متن + فاصلهٔ منظم</small></div></div></div>'
                .'<div class="note inline">فاصله‌های پایه: ۴ / ۸ / ۱۶ / ۲۴ / ۴۸ پیکسل. هر بخش فقط یک پیام اصلی داشته باشد.</div>',
        ];
    }

    private function pagePattern(array $c): array
    {
        $pattern = '<svg viewBox="0 0 400 240" preserveAspectRatio="none"><defs><pattern id="p" width="60" height="60" patternUnits="userSpaceOnUse"><circle cx="30" cy="30" r="22" fill="none" stroke="'.$c['accent'].'" stroke-width="1.4" opacity=".55"/><circle cx="0" cy="0" r="8" fill="'.$c['accent'].'" opacity=".25"/></pattern></defs><rect width="400" height="240" fill="'.$c['dark'].'"/><rect width="400" height="240" fill="url(#p)"/></svg>';

        return [
            'eyebrow' => 'هویت بصری / عناصر گرافیکی',
            'title' => 'زبان گرافیکی و نقش‌مایه',
            'sub' => 'نقش‌مایه از هندسهٔ لوگو و پالت برند ساخته می‌شود؛ نه از تزئینات پراکنده.',
            'body' => '<div class="pattern-board"><div class="pattern-main">'.$pattern.'<div class="pattern-title">الگوی پایه</div></div>'
                .'<div class="pattern-secondary"><div class="seed-grid">'.str_repeat('<i></i>', 10).'</div><span>واحد سازندهٔ نقش</span></div></div>'
                .'<div class="graphic-rules"><div><b>هم‌راستایی</b><p>عناصر گرافیکی با شبکهٔ صفحه هم‌راستا باشند.</p></div><div><b>تراکم</b><p>حداکثر ۳۰٪ سطح را پوشش دهد.</p></div><div><b>رنگ</b><p>فقط از پالت برند استفاده شود.</p></div></div>',
        ];
    }

    private function pagePhotography(array $c): array
    {
        return [
            'eyebrow' => 'هویت بصری / تصویر',
            'title' => 'عکاسی و جهت هنری',
            'sub' => 'نور طبیعی، مواد واقعی و لحظه‌های انسانی؛ دور از تصویرسازی کلیشه‌ای.',
            'body' => '<div class="photo-hero" style="background:linear-gradient(135deg,'.$c['primary'].','.$c['accent'].')"><div>'.e($c['tagline'] ?: $c['name']).'</div></div>'
                .'<div class="photo-rules"><div><b>چه چیزی</b><p>'.$this->eList(array_slice((array) ($c['visual']['imagery'] ?? []), 0, 3), 'مواد واقعی، نور طبیعی، لحظهٔ انسانی').'</p></div><div><b>چه چیزی نه</b><p>عکس استوک کلیشه‌ای، فیلتر سنگین، جزئیات مصنوعی.</p></div></div>'
                .'<div class="do-dont"><div class="do"><b>درست</b><span>نور نرم و طبیعی</span><span>بافت واقعی متریال</span></div><div class="dont"><b>نادرست</b><span>اشباع رنگ بالا</span><span>پس‌زمینهٔ شلوغ</span></div></div>',
        ];
    }

    private function pagePackaging(array $c): array
    {
        $products = array_slice($c['products'], 0, 3);
        if ($products === []) {
            $products = [$c['name'], 'نسخهٔ ویژه', 'هدیه'];
        }
        $packs = '';
        $colors = [$c['primary'], $c['accent'], $c['dark']];
        foreach ($products as $i => $product) {
            $bg = $colors[$i % 3];
            $fg = $this->onColor($bg);
            $packs .= '<div class="pack" style="background:'.$bg.';color:'.$fg.'"><span class="pack-top">JARIST / '.$this->fa(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)).'</span>'
                .($c['logo'] ? '<img class="pack-logo" src="'.$c['logo'].'" alt="">' : '')
                .'<strong>'.e($this->shorten($product, 18)).'</strong><small>'.e($c['tagline']).'</small><span class="pack-line"></span><small>'.e($c['category'] ?: 'محصول برند').'</small></div>';
        }

        return [
            'eyebrow' => 'کاربرد هویت / بسته‌بندی',
            'title' => 'سیستم بسته‌بندی',
            'sub' => 'بسته‌بندی باید سریع شناخته شود و در دست، خوانا و کاربردی باشد.',
            'body' => '<div class="pack-stage">'.$packs.'</div>'
                .'<div class="three-rules"><div><b>پایداری</b><p>ساختار ثابت، رنگ متغیر بر اساس محصول.</p></div><div><b>شناخت</b><p>لوگو در نقطهٔ ثابت و قابل‌دیدن.</p></div><div><b>سلسله‌مراتب</b><p>نام محصول اول، جزئیات بعد.</p></div></div>',
        ];
    }

    private function pageStationery(array $c): array
    {
        $phone = (string) ($c['contact']['phone'] ?? '');
        $email = (string) ($c['contact']['email'] ?? '');
        $logo = $c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<b>'.e($c['name']).'</b>';

        return [
            'eyebrow' => 'کاربرد هویت / اقلام سازمانی',
            'title' => 'اقلام اداری و تجربهٔ حضوری',
            'sub' => 'هویت باید از کارت و سربرگ تا فضای فیزیکی، یکپارچه بماند.',
            'body' => '<div class="stationery">'
                .'<div class="station-card" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'"><div class="st-logo">'.$logo.'</div><div class="st-name">'.e($c['name']).'</div><small>'.e($c['category']).'</small><div class="st-contact" dir="ltr">'.e($phone).'<br>'.e($email).'</div></div>'
                .'<div class="station-letter"><div class="letter-logo">'.$logo.'</div><div class="letter-lines"><i></i><i></i><i></i><i></i></div><div class="letter-footer">'.e($c['name']).'</div></div>'
                .'<div class="station-envelope" style="background:'.$c['accent'].';color:'.$this->onColor($c['accent']).'">'.$logo.'<span>'.e($c['name']).'</span></div>'
                .'</div>'
                .($c['mockup'] ? '<div class="mockup-photo"><img src="'.$c['mockup'].'" alt="موکاپ ست اداری"></div>' : '')
                .'<div class="spec-row"><div><span>کارت</span><b>۸۵×۵۵mm</b></div><div><span>سربرگ</span><b>A4</b></div><div><span>پاکت</span><b>DL</b></div></div>',
        ];
    }

    private function pageObjects(array $c): array
    {
        $logo = $c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '<b>'.e($c['name']).'</b>';

        if (! empty($c['realMockups'])) {
            $photos = '';
            foreach ($c['realMockups'] as $mockup) {
                $photos .= '<figure class="real-shot"><img src="'.$mockup['src'].'" alt=""><figcaption>'.e($mockup['name']).'</figcaption></figure>';
            }

            return [
                'eyebrow' => 'کاربرد هویت / اشیاء',
                'title' => 'لوگو روی اشیاء واقعی',
                'sub' => 'لوگوی برند روی عکس واقعی کارت، ست اداری، لیوان و پرچم نشسته است.',
                'body' => '<div class="real-grid">'.$photos.'</div>'
                    .'<div class="note inline">هر تصویر از یک عکس واقعی با ترکیب پرسپکتیو لوگو ساخته شده است؛ ادمین می‌تواند قالب‌ها را جایگزین کند.</div>',
            ];
        }

        return [
            'eyebrow' => 'کاربرد هویت / اشیاء',
            'title' => 'لوگو روی اشیاء واقعی',
            'sub' => 'هویت برند وقتی معنا پیدا می‌کند که روی پرچم، لیوان و وسایل روزمره دیده شود.',
            'body' => '<div class="objects">'
                .'<div class="object flag-object"><div class="flag-pole"></div><div class="flag" style="background:'.$c['primary'].'">'.$logo.'<span>'.e($c['name']).'</span></div><small>پرچم</small></div>'
                .'<div class="object cup-object"><div class="cup" style="background:'.$c['accent'].'"><div class="cup-handle"></div>'.$logo.'</div><small>لیوان / ماگ</small></div>'
                .'<div class="object tote-object"><div class="tote" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'"><div class="tote-handle"></div>'.$logo.'<span>'.e($c['tagline']).'</span></div><small>ساک دستی</small></div>'
                .'</div>'
                .'<div class="note inline">لوگو روی هر شیء با همان نسبت و حریم امن چاپ می‌شود؛ رنگ شیء از پالت برند انتخاب شده است.</div>',
        ];
    }

    private function pageSocial(array $c): array
    {
        $logo = $c['logo'] ? '<img class="social-logo" src="'.$c['logo'].'" alt="">' : '';
        $posts = [
            ['post dark', $c['primary'], $c['onPrimary'], 'پیام برند', $c['tagline'] ?: $c['name'], $logo],
            ['post accent', $c['accent'], $this->onColor($c['accent']), 'معرفی محصول', $c['products'][0] ?? $c['name'], $logo],
            ['post paper', $c['paper'], '#282B27', 'نقل‌قول', $c['strategy']['purpose'] ?? $c['name'], $logo],
            ['post dark2', $c['dark'], '#F5F0E6', 'پشت صحنه', $c['values'][0]['value'] ?? $c['name'], $logo],
        ];
        $html = '';
        foreach ($posts as [$class, $bg, $fg, $label, $text, $mark]) {
            $html .= '<div class="'.$class.'" style="background:'.$bg.';color:'.$fg.'"><span>'.$label.'</span>'.($mark ?: '').'<b>'.e($this->shorten($text, 80)).'</b><small>@'.str_replace(' ', '', $c['name']).'</small></div>';
        }

        return [
            'eyebrow' => 'کاربرد هویت / شبکه اجتماعی',
            'title' => 'سیستم محتوای شبکه‌های اجتماعی',
            'sub' => 'قالب‌ها باید قابل تکرار باشند؛ اما همهٔ پست‌ها شبیه هم نشوند.',
            'body' => '<div class="social-grid">'.$html.'</div>'
                .'<div class="three-rules"><div><b>۴ قالب پایه</b><p>پیام، محصول، نقل‌قول، پشت صحنه.</p></div><div><b>ابعاد</b><p>پست ۱۰۸۰×۱۰۸۰ / استوری ۱۰۸۰×۱۹۲۰.</p></div><div><b>ثبات</b><p>لوگو، رنگ و لحن در همهٔ پست‌ها یکسان.</p></div></div>',
        ];
    }

    private function pageWeb(array $c): array
    {
        $logo = $c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '';
        $cta = $c['strategy']['uvp'] ?? 'شروع کنید';

        return [
            'eyebrow' => 'کاربرد هویت / دیجیتال',
            'title' => 'وب‌سایت و تجربهٔ دیجیتال',
            'sub' => 'وب‌سایت باید محصول را سریع معرفی کند و خرید را ساده نگه دارد.',
            'body' => '<div class="web-mock"><div class="browser-bar"><span></span><span></span><span></span><small>'.e($c['contact']['website'] ?? 'brand.ir').'</small></div>'
                .'<div class="web-header"><div class="web-logo">'.$logo.'<b>'.e($c['name']).'</b></div><span>محصولات</span><span>درباره</span><span>تماس</span></div>'
                .'<div class="web-hero" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'"><div><small>'.e($c['category']).'</small><h3>'.e($c['tagline'] ?: $c['name']).'</h3><p>'.e($this->shorten($cta, 90)).'</p><i>مشاهده</i></div>'
                .($c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '').'</div></div>'
                .'<div class="three-rules"><div><b>پیام اول</b><p>در پنج ثانیه معلوم شود چه می‌فروشید.</p></div><div><b>یک اقدام</b><p>در هر صفحه فقط یک دکمهٔ اصلی.</p></div><div><b>سرعت</b><p>تصویر سبک و متن خوانا.</p></div></div>',
        ];
    }

    private function pageMotion(array $c): array
    {
        return [
            'eyebrow' => 'کاربرد هویت / حرکت و کمپین',
            'title' => 'حرکت، انیمیشن و کمپین',
            'sub' => 'حرکت برند باید آرام، کوتاه و هدفمند باشد؛ نه نمایشی و مزاحم.',
            'body' => '<div class="two-col motion"><div><h3>قواعد حرکت</h3><ul class="check-list"><li>مدت ۱۵۰–۳۰۰ میلی‌ثانیه.</li><li>ورود نرم، خروج سریع‌تر.</li><li>بدون پرش و چرخش غیرضروری.</li><li>احترام به کاهش حرکت (reduced motion).</li></ul>'
                .'<div class="motion-wave"><i></i><i></i><i></i><i></i><i></i><i></i></div></div>'
                .'<div class="campaign"><div class="campaign-card" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'"><small>کمپین</small><b>'.e($c['tagline'] ?: $c['name']).'</b><span>'.e($c['strategy']['core_message'] ?? '').'</span></div></div></div>'
                .'<div class="note inline">در رسانه‌های بزرگ، یک پیام اصلی و یک نقطهٔ کانونی کافی است.</div>',
        ];
    }

    private function pageAccessibility(array $c): array
    {
        return [
            'eyebrow' => 'حاکمیت برند',
            'title' => 'دسترس‌پذیری، زبان و بومی‌سازی',
            'sub' => 'برند فارسی‌زبان باید در جزئیات نوشتار، عدد، فاصله و جهت‌نمایی دقیق باشد.',
            'body' => '<div class="two-col"><div><ul class="check-list"><li>همهٔ متن‌ها راست‌چین و RTL.</li><li>اعداد فارسی در محتوای فارسی.</li><li>حداقل اندازهٔ متن ۱۶ پیکسل در وب.</li><li>کنتراست حداقل ۴.۵:۱.</li><li>متن جایگزین برای تصاویر.</li></ul></div>'
                .'<div class="a11y-card"><b>چک‌لیست سریع</b><span>□ کنتراست</span><span>□ اندازهٔ لمس ۴۴px</span><span>□ تمرکز کیبورد</span><span>□ متن جایگزین</span><span>□ عدم اتکا به رنگ تنها</span></div></div>',
        ];
    }

    private function pageAssets(array $c): array
    {
        $items = [
            'لوگوی اصلی (SVG / PNG)',
            'نسخهٔ تک‌رنگ و معکوس',
            'پالت رنگ (HEX)',
            'فونت فارسی',
            'موکاپ ست اداری',
            'این برندبوک (PDF / HTML)',
        ];
        $list = '';
        foreach ($items as $item) {
            $list .= '<div><span>✓</span>'.e($item).'</div>';
        }

        return [
            'eyebrow' => 'مدیریت دارایی‌ها',
            'title' => 'فایل‌های مستر و تحویل به تیم',
            'sub' => 'فایل‌ها باید نسخه‌بندی، نام‌گذاری و برای رسانهٔ مقصد آماده باشند.',
            'body' => '<div class="asset-list">'.$list.'</div>'
                .'<div class="note inline">همهٔ فایل‌ها از پنل برندینگ قابل دانلود هستند و در برندبوک به‌عنوان مرجع واحد استفاده می‌شوند.</div>',
        ];
    }

    private function pageAiRules(array $c): array
    {
        $rules = [
            'هر خروجی با لوگو، پالت و لحن همین کتاب ساخته شود.',
            'لوگو بدون تحریف، رنگ غیرمجاز یا افکت اضافه.',
            'از ادعای درمانی، علمی یا کیفیت بدون منبع پرهیز شود.',
            'متن‌ها کوتاه، انسانی و بدون اصطلاح تخصصی باشند.',
            'برای هر رسانه، نسبت و اندازهٔ درست انتخاب شود.',
            'خروجی نهایی قبل از انتشار توسط تیم برند بازبینی شود.',
        ];
        $items = '';
        foreach ($rules as $i => $rule) {
            $items .= '<div><span>'.$this->fa((string) ($i + 1)).'</span><p>'.e($rule).'</p></div>';
        }

        return [
            'eyebrow' => 'تحویل برای مدل هوش مصنوعی',
            'title' => 'قواعد تولید خروجی با هوش مصنوعی',
            'sub' => 'مدل باید از برندبوک به‌عنوان مرجع تصمیم استفاده کند، نه منبع الهام آزاد.',
            'body' => '<div class="ai-rules">'.$items.'</div>'
                .'<div class="ai-prompt" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'"><span>پرامپت آماده برای تیم</span><p>برند «'.e($c['name']).'» با شعار «'.e($c['tagline']).'»؛ لحن: '.e($c['verbal']['tone'] ?? '').'؛ رنگ اصلی '.e($c['primary']).' و مکمل '.e($c['accent']).'. خروجی باید ساده، خوانا و بدون ادعای اضافه باشد.</p></div>',
        ];
    }

    private function pageTokens(array $c): array
    {
        $tokens = [
            ['رنگ اصلی', $c['primary']],
            ['رنگ مکمل', $c['accent']],
            ['تیره', $c['dark']],
            ['کاغذ', $c['paper']],
            ['فونت فارسی', 'Kalameh FaNum'],
            ['فونت لاتین', 'Inter'],
            ['جهت', 'RTL'],
            ['شعاع', '۸ px'],
        ];
        $rows = '';
        foreach ($tokens as [$label, $value]) {
            $rows .= '<div><span>'.$label.'</span><b dir="ltr">'.e($value).'</b></div>';
        }
        $checklist = [
            'لوگو روی همهٔ زمینه‌ها درست است.',
            'کنتراست متن‌ها تأیید شده است.',
            'پیام اصلی با لحن برند هم‌خوان است.',
            'همهٔ فایل‌ها نسخهٔ درست دارند.',
            'ابعاد و فاصله‌ها از توکن‌ها پیروی می‌کنند.',
        ];
        $checks = '';
        foreach ($checklist as $item) {
            $checks .= '<span>□ '.e($item).'</span>';
        }

        return [
            'eyebrow' => 'سیستم طراحی / توکن‌ها',
            'title' => 'توکن‌های پایه و چک‌لیست نهایی',
            'sub' => 'این صفحه مرجع سریع برای تبدیل قواعد برند به تنظیمات طراحی و تولید است.',
            'body' => '<div class="tokens">'.$rows.'</div><div class="final-check">'.$checks.'</div>',
        ];
    }

    private function pageContact(array $c): array
    {
        $contact = $c['contact'];
        $rows = '';
        $map = [
            'phone' => 'تلفن',
            'email' => 'ایمیل',
            'website' => 'وب‌سایت',
            'address' => 'آدرس',
        ];
        foreach ($map as $key => $label) {
            if (! empty($contact[$key])) {
                $rows .= '<div><span>'.$label.'</span><b dir="ltr">'.e((string) $contact[$key]).'</b></div>';
            }
        }
        $socials = array_values(array_filter(array_map(fn ($s) => trim((string) $s), (array) ($contact['socials'] ?? []))));
        if ($socials !== []) {
            $rows .= '<div><span>شبکه‌های اجتماعی</span><b dir="ltr">'.e(implode(' · ', $socials)).'</b></div>';
        }

        return [
            'eyebrow' => 'تماس و ارتباط',
            'title' => 'اطلاعات تماس برند',
            'sub' => 'همهٔ نقاط تماس باید یک صدا، یک تصویر و یک تجربه بسازند.',
            'body' => '<div class="contact-panel" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'">'
                .($c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '')
                .'<h3>'.e($c['name']).'</h3><p>'.e($c['tagline']).'</p>'
                .'<div class="contact-rows">'.$rows.'</div></div>',
        ];
    }

    private function backCover(array $c, int $total): string
    {
        return '<article class="sheet back-cover">'
            .'<div class="back-inner" style="background:'.$c['primary'].';color:'.$c['onPrimary'].'">'
            .($c['logo'] ? '<img src="'.$c['logo'].'" alt="">' : '')
            .'<h2>'.e($c['name']).'</h2><p>'.e($c['tagline']).'</p>'
            .'<div class="back-rule"></div>'
            .'<span>BRAND BOOK · نسخه '.$this->fa((string) $c['version']).' · '.e($c['date']).'</span>'
            .'<small>تهیه‌شده با جاریست — یک حساب، یک کیف پول، یک ایجنت.</small>'
            .'</div><span class="back-num">'.$this->fa((string) $total).'</span></article>';
    }

    private function css(array $c): string
    {
        $css = str_replace([
            '[[P]]', '[[A]]', '[[D]]', '[[PAPER]]', '[[INK]]', '[[ONP]]',
        ], [
            $c['primary'], $c['accent'], $c['dark'], $c['paper'], $c['ink'], $c['onPrimary'],
        ], <<<'CSS'
@font-face{font-family:Kalameh;src:url(data:font/woff2;base64,__REG__) format("woff2");font-weight:400;font-display:swap}
@font-face{font-family:Kalameh;src:url(data:font/woff2;base64,__BOLD__) format("woff2");font-weight:700;font-display:swap}
@page{size:A4;margin:0}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:#e9e4d8}
body{font-family:Kalameh,Tahoma,sans-serif;color:[[INK]];font-size:10.5pt;line-height:1.85;print-color-adjust:exact;-webkit-print-color-adjust:exact}
.sheet{position:relative;width:210mm;height:297mm;background:[[PAPER]];margin:0 auto 18px;padding:14mm 16mm 18mm;display:flex;flex-direction:column;overflow:hidden;page-break-after:always;break-after:page;box-shadow:0 10px 35px rgba(40,43,39,.12)}
.sheet:last-child{page-break-after:auto}
.sheet-head{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(40,43,39,.16);padding-bottom:2.3mm;margin-bottom:5mm;font-size:8pt;color:#7d857a}
.eyebrow{display:flex;align-items:center;gap:2mm;font-weight:700;color:#6f786c}
.dot{width:2mm;height:2mm;border-radius:50%;background:[[A]];display:inline-block}
.page-index{font-family:Arial,sans-serif;direction:ltr;color:#8b9387}
h2{font-size:23pt;line-height:1.45;color:[[P]];margin:0 0 1.5mm;font-weight:700;letter-spacing:-.2px}
.sub{font-size:9.5pt;color:#6f766b;margin:0 0 6mm;max-width:94%}
.body{flex:1;min-height:0}
.sheet-foot{position:absolute;bottom:7mm;right:16mm;left:16mm;display:flex;align-items:center;justify-content:space-between;border-top:1px solid rgba(40,43,39,.14);padding-top:2.2mm;color:#81877c;font-size:7.5pt}
.foot-brand{font-weight:700;color:[[P]]}
.mark{color:[[A]]}
.foot-num{font-family:Arial,sans-serif;font-weight:700;color:[[P]];direction:ltr}
h3{font-size:12pt;color:[[P]];margin:2mm 0 1.5mm}
p{margin:1.5mm 0 3mm}
ul{margin:2mm 0;padding-right:5mm}
li{margin:1mm 0}
.note{background:#ece6da;border-right:1.2mm solid [[A]];padding:3mm 4mm;border-radius:1.5mm;margin-top:4mm;font-size:8.5pt;line-height:1.9}
.note.inline{margin-top:5mm}
.chip{border:1px solid rgba(245,240,230,.35);border-radius:999px;padding:1.2mm 3mm;font-size:7pt;letter-spacing:.12em}
/* cover */
.cover{padding:0;display:flex;flex-direction:row-reverse;background:[[P]];color:[[ONP]]}
.cover-visual{width:45%;position:relative;overflow:hidden}
.cover-visual.pattern{background:
radial-gradient(circle at 68% 22%,[[A]]33,transparent 34%),
radial-gradient(circle at 22% 78%,[[A]]22,transparent 30%),
repeating-radial-gradient(circle at 50% 50%,transparent 0 11mm,rgba(255,255,255,.045) 11mm 11.4mm),
linear-gradient(155deg,[[D]],[[P]] 62%,[[D]])}
.cover-watermark{position:absolute;left:-18mm;bottom:-12mm;width:120mm;height:120mm;object-fit:contain;opacity:.1;filter:brightness(0) invert(1)}
.cover-orbit{position:absolute;width:74mm;height:74mm;border:1.4mm solid [[A]];border-radius:50%;right:-24mm;top:26mm;opacity:.35}
.cover-orbit.small{width:34mm;height:34mm;border-width:.8mm;left:12mm;bottom:18mm;top:auto;right:auto;opacity:.5}
.cover-visual:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,[[P]] 0%,transparent 18%,transparent 82%,[[P]] 100%);opacity:.5}
.cover-panel{width:55%;padding:16mm 15mm;display:flex;flex-direction:column;justify-content:space-between}
.cover-top{display:flex;justify-content:space-between;align-items:center;font-size:7.5pt;color:[[ONP]];opacity:.85}
.cover-main{display:flex;flex-direction:column;justify-content:center;flex:1}
.cover-logo img{width:30mm;height:30mm;object-fit:contain;background:#fff;border-radius:4mm;padding:3mm;margin-bottom:8mm}
.cover-name{font-size:38pt;font-weight:700;line-height:1.3}
.cover-tagline{font-size:14pt;color:[[A]];margin-top:2mm}
.cover-rule{width:18mm;height:1.4mm;background:[[A]];border-radius:2mm;margin:7mm 0}
.cover-desc{font-size:9pt;color:[[ONP]];opacity:.8;line-height:2;max-width:75mm}
.cover-bottom{display:flex;justify-content:space-between;font-size:7pt;opacity:.65;letter-spacing:.08em;border-top:1px solid rgba(255,255,255,.16);padding-top:3mm}
/* toc */
.toc-layout{display:grid;grid-template-columns:1fr 1.1fr;gap:10mm}
.toc-card{background:[[P]];color:[[ONP]];padding:5mm;border-radius:2mm}
.toc-title{font-size:13pt;font-weight:700;margin-bottom:3mm;color:[[A]]}
.toc{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr;gap:0}
.toc li{display:flex;gap:3mm;border-bottom:1px solid rgba(255,255,255,.14);padding:1.5mm 0;font-size:8pt}
.toc li span{font-family:Arial,sans-serif;color:[[A]];direction:ltr;font-weight:700}
.doc-meta{display:grid;grid-template-columns:1fr 1.4fr;gap:1mm 3mm;margin-top:4mm;font-size:7.5pt}
.doc-meta span{color:rgba(255,255,255,.55)}
/* snapshot */
.snapshot{display:grid;grid-template-columns:.95fr 1.05fr;gap:5mm}
.snapshot-main{background:[[P]];color:[[ONP]];border-radius:2mm;padding:10mm 6mm;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;overflow:hidden;min-height:70mm}
.snapshot-main img{width:26mm;height:26mm;object-fit:contain;background:#fff;border-radius:3mm;padding:3mm;margin-bottom:4mm}
.snapshot-mark{font-size:28pt;color:[[A]]}
.snapshot-title{font-size:22pt;font-weight:700}
.snapshot-tag{font-size:8.5pt;color:[[A]];margin-top:2mm;text-align:center}
.facts{display:grid;grid-template-columns:1fr 1fr;gap:2mm}
.facts div{background:#ece6da;border-radius:1.5mm;padding:3mm;display:flex;flex-direction:column;justify-content:center}
.facts span{font-size:7pt;color:#858b7f}
.facts b{font-size:8.5pt;color:[[P]];line-height:1.7}
.mini-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm;margin-top:5mm}
.mini-card{border:1px solid #dcd5c7;border-radius:2mm;padding:3.5mm}
.card-no{font-family:Arial,sans-serif;color:[[A]];font-weight:700;font-size:8pt}
.mini-card h3{margin:.5mm 0 1mm;font-size:10pt}
.mini-card p{font-size:7.5pt;color:#72796f;margin:0;line-height:1.9}
/* story */
.two-col{display:grid;grid-template-columns:1.05fr .95fr;gap:7mm}
.story-copy{font-size:9pt;line-height:2.05}
.lead{font-size:15pt;font-weight:700;color:[[P]];line-height:1.8}
.quote-panel{background:[[P]];color:[[ONP]];border-radius:2mm;padding:9mm 7mm;display:flex;flex-direction:column;justify-content:center;min-height:95mm}
.quote-panel span{font-family:Arial,sans-serif;font-size:7pt;letter-spacing:.15em;color:[[A]];direction:ltr}
.quote-panel strong{font-size:17pt;line-height:1.95;margin:5mm 0}
.quote-panel i{font-size:7.5pt;color:rgba(255,255,255,.6);font-style:normal}
/* purpose */
.purpose-stack{display:grid;gap:3mm}
.stack-row{display:grid;grid-template-columns:26mm 1fr;gap:5mm;border:1px solid #dcd5c7;border-radius:2mm;padding:4mm;align-items:center}
.stack-label b{display:block;color:[[A]];font-size:9pt}
.stack-label span{font-family:Arial,sans-serif;font-size:6.5pt;color:#8b9387;direction:ltr;letter-spacing:.1em}
.stack-row h3{margin:0 0 1mm;font-size:12pt}
.stack-row p{font-size:8pt;color:#6e756b;margin:0;line-height:1.9}
/* positioning */
.position-panel{background:[[P]];color:[[ONP]];padding:5mm 6mm;border-radius:2mm}
.position-panel span{font-family:Arial,sans-serif;font-size:6.5pt;color:[[A]];letter-spacing:.12em;direction:ltr}
.position-panel p{font-size:13pt;line-height:1.95;margin:2mm 0 0}
.position-grid{display:grid;grid-template-columns:1fr 1fr;gap:2mm;margin-top:4mm}
.position-grid .cell{background:#ece6da;border-radius:1.5mm;padding:3mm;display:flex;flex-direction:column;gap:1mm}
.position-grid span{font-size:7pt;color:#858b7f}
.position-grid b{font-size:8pt;color:[[P]];line-height:1.8}
.avoid-row{display:flex;gap:1.5mm;align-items:center;flex-wrap:wrap;margin-top:4mm;font-size:7pt;color:#777d73}
.avoid-row i{font-style:normal;background:#e4ddd0;border-radius:999px;padding:1mm 2.5mm}
/* personas */
.persona-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(52mm,1fr));gap:3mm}
.persona{border:1px solid #dcd5c7;border-radius:2mm;padding:4mm;display:flex;flex-direction:column;min-height:72mm}
.persona-top span{font-family:Arial,sans-serif;font-size:6.5pt;color:[[A]]}
.persona-top b{display:block;font-size:10pt;color:[[P]];margin-top:1mm}
.persona p{font-size:7.5pt;line-height:1.95;flex:1;margin:3mm 0}
.persona-need{background:#ece6da;border-radius:1.5mm;padding:2.5mm;font-size:7pt}
.persona-need b{display:block;color:[[P]]}
/* values */
.values-grid{display:grid;grid-template-columns:1fr 1fr;gap:3mm}
.value-card{background:#ece6da;border-radius:2mm;padding:4mm;min-height:32mm}
.value-card span{font-family:Arial,sans-serif;font-weight:700;color:[[A]];font-size:7.5pt}
.value-card h3{font-size:11pt;margin:.5mm 0}
.value-card p{font-size:7.5pt;margin:0 0 1.5mm;line-height:1.9}
.value-card em{font-size:6.5pt;color:#7b8177;font-style:normal}
.chips{display:flex;gap:1.5mm;flex-wrap:wrap;margin:4mm 0}
.chips span{background:[[P]];color:[[ONP]];border-radius:999px;padding:1.2mm 3.5mm;font-size:7.5pt}
.sliders{border-top:1px solid #dcd5c7;padding-top:3mm;font-size:7.5pt}
.sliders span{display:block;color:#858b7f;font-size:7pt}
.sliders b{color:[[P]];font-size:8.5pt}
/* architecture */
.architecture{text-align:center;padding-top:2mm}
.arch-root{display:inline-flex;flex-direction:column;background:[[P]];color:[[ONP]];padding:3mm 12mm;border-radius:2mm;font-size:16pt;font-weight:700}
.arch-root small{font-family:Arial,sans-serif;font-size:6pt;letter-spacing:.12em;color:[[A]]}
.arch-branch{display:grid;grid-template-columns:repeat(3,1fr);gap:2.5mm;margin:7mm 0 4mm}
.arch-branch div{background:#e9e3d7;border-radius:1.5mm;padding:2.5mm;font-weight:700;color:[[P]];font-size:8pt}
.arch-branch small{display:block;font-size:6pt;color:#929b8d;margin-top:1mm;font-weight:400}
.naming-formula{display:flex;justify-content:space-between;align-items:center;background:#ece6da;border-radius:1.5mm;padding:3mm 4mm;font-size:7.5pt}
.naming-formula b{color:[[A]]}
/* voice */
.voice-matrix{display:grid;gap:2.5mm}
.voice-row{display:grid;grid-template-columns:22mm 1fr;gap:1.5mm 4mm;padding:3mm 4mm;background:#ece6da;border-radius:1.5mm}
.voice-row>b{color:[[P]];font-size:8.5pt;grid-row:span 2}
.voice-row p{margin:0;font-size:8pt}
.voice-do,.voice-dont{grid-column:2;font-size:7pt;padding:1.2mm 2.5mm;border-radius:1mm}
.voice-do{background:#dfe6db;color:#294f3d}
.voice-dont{background:#eadbd4;color:#814d43}
.wordbanks{margin-top:4mm;font-size:7.5pt}
.wordbanks>div>span{display:block;color:#858b7f;font-size:7pt;margin-bottom:1.5mm}
.wordbank{display:flex;gap:1.5mm;flex-wrap:wrap}
.wordbank i{font-style:normal;border:1px solid #b9c3b4;border-radius:999px;padding:1mm 2.5mm;font-size:7pt;color:[[P]]}
.wordbank.avoid i{border-color:#d8bdb3;color:#8b4d41}
/* messages */
.message-hero{background:[[P]];color:[[ONP]];padding:5mm 6mm;border-radius:2mm;display:flex;flex-direction:column}
.message-hero span{font-family:Arial,sans-serif;font-size:6.5pt;letter-spacing:.15em;color:[[A]];direction:ltr}
.message-hero strong{font-size:16pt;line-height:1.9;margin:2mm 0}
.message-hero small{color:rgba(255,255,255,.65);font-size:8pt}
.message-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(50mm,1fr));gap:2mm;margin-top:4mm}
.message-grid div{border:1px solid #dcd5c7;border-radius:1.5mm;padding:3mm;display:flex;flex-direction:column}
.message-grid span{font-size:6.5pt;color:#8b9285}
.message-grid b{font-size:8.5pt;color:[[P]]}
/* logo */
.logo-stage{background:[[P]];border-radius:2mm;min-height:82mm;display:flex;align-items:center;justify-content:center;padding:8mm}
.logo-stage img{width:56mm;height:56mm;object-fit:contain;background:#fff;border-radius:4mm;padding:5mm}
.logo-fallback{font-size:26pt;color:[[ONP]]}
.logo-rationale{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm;margin-top:4mm}
.logo-rationale div{border-top:1mm solid [[A]];padding-top:2mm}
.logo-rationale b{color:[[P]];font-size:8.5pt}
.logo-rationale p{font-size:7.5pt;margin:1mm 0;line-height:1.8}
/* safe zone */
.grid-diagram{display:grid;grid-template-columns:1fr .95fr;gap:5mm;align-items:center}
.safe-zone{border:1px dashed #899183;position:relative;padding:12mm;background:#e9e3d7;min-height:70mm;display:flex;align-items:center;justify-content:center}
.safe-zone img{width:36mm;height:36mm;object-fit:contain}
.safe-zone b{font-size:14pt;color:[[P]]}
.measure{position:absolute;font-family:Arial,sans-serif;font-size:6pt;color:#889183}
.measure.top{top:2mm;right:50%}.measure.bottom{bottom:2mm;right:50%}.measure.right{right:2mm;top:50%}.measure.left{left:2mm;top:50%}
.grid-rules p,.grid-rules li{font-size:7.5pt}
.spec-row{display:flex;gap:2mm;margin-top:3mm;flex-wrap:wrap}
.spec-row div{flex:1;min-width:24mm;background:#ece6da;border-radius:1mm;padding:2mm;display:flex;flex-direction:column}
.spec-row span{font-size:6.5pt;color:#899083}
.spec-row b{font-size:7.5pt;color:[[P]]}
/* variants */
.variants{display:grid;grid-template-columns:1fr 1fr;gap:2.5mm}
.variant{border-radius:1.5mm;min-height:34mm;padding:3mm;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2mm}
.variant img{width:20mm;height:20mm;object-fit:contain}
.variant b{font-size:12pt}
.variant small{font-size:6.5pt;opacity:.8}
.on-cream{background:[[PAPER]];border:1px solid #d9d3c6}
.on-brand{background:[[P]];color:[[ONP]]}
.on-white{background:#fff;border:1px solid #dedede}
.on-dark{background:[[D]];color:#F5F0E6}
.mono img{filter:grayscale(1) contrast(1.2)}
.invert img{filter:brightness(0) invert(1)}
.spec-table{margin-top:4mm;border:1px solid #d9d3c6;border-radius:1.5mm;overflow:hidden}
.spec-table>div{display:grid;grid-template-columns:1fr 1.2fr 1fr;padding:1.8mm 3mm;gap:2mm;font-size:7.5pt;border-bottom:1px solid #e4dfd4}
.spec-table>div:first-child{background:[[P]];color:[[ONP]]}
.spec-table>div:last-child{border:0}
/* misuse */
.misuse-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm}
.misuse{background:#ece6da;border-radius:1.5mm;padding:3mm;min-height:34mm;display:flex;flex-direction:column;justify-content:center;align-items:center}
.bad-logo{min-height:16mm;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12pt}
.bad-logo img{max-width:18mm;max-height:16mm;object-fit:contain}
.squeezed{transform:scaleX(.5)}
.rotated{transform:rotate(-12deg)}
.tinted{filter:sepia(1) hue-rotate(220deg) saturate(3)}
.shadowed{filter:drop-shadow(2mm 2mm 1mm #777)}
.crowded{outline:1px dashed #a4aa9e;outline-offset:-1mm}
.busy{background:repeating-linear-gradient(45deg,#ddd 0 3px,#aeb6a9 3px 6px);padding:2mm}
.misuse b{font-size:7.5pt;color:[[P]];text-align:center;margin-top:1mm}
.misuse small{font-size:6.5pt;text-align:center;color:#7b8177}
/* palette */
.palette-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:2.5mm}
.swatch{height:34mm;border-radius:1.5mm;padding:3mm;display:flex;flex-direction:column;justify-content:flex-end}
.swatch b{font-size:8.5pt}
.swatch strong{font-family:Arial,sans-serif;font-size:7pt;direction:ltr;margin-top:1mm}
.swatch small{font-size:6.5pt;opacity:.8}
.color-ratio{margin-top:5mm}
.color-ratio p{font-size:7.5pt;color:#73796f;margin-top:2mm}
/* contrast */
.contrast-grid{display:grid;grid-template-columns:1fr 1fr;gap:2.5mm}
.contrast-pair{height:28mm;border-radius:1.5mm;padding:3mm;display:flex;flex-direction:column;justify-content:center}
.contrast-pair span{font-size:7pt}
.contrast-pair b{font-family:Arial,sans-serif;font-size:15pt;direction:ltr;margin:.5mm 0}
.contrast-pair small{font-size:7pt}
/* typography */
.type-specimen{display:grid;grid-template-columns:1fr 1fr;gap:3mm}
.type-fa,.type-latin{background:#e9e3d7;border-radius:1.5mm;padding:4mm;display:flex;flex-direction:column}
.type-fa span,.type-latin span{font-size:6.5pt;color:#80887b}
.type-fa strong{font-size:27pt;color:[[P]];line-height:1.6}
.type-latin strong{font-family:Arial,sans-serif;font-size:26pt;color:[[P]];direction:ltr}
.type-fa p,.type-latin p{font-family:Arial,sans-serif;font-size:8pt;color:#80917a;direction:ltr;margin:0}
.type-fa small,.type-latin small{font-size:6.5pt;color:#858b80;margin-top:1mm}
.type-scale{display:grid;gap:2mm;margin-top:4mm}
.type-scale>div{border-bottom:1px solid #ded8ca;padding:2mm 0;display:flex;align-items:center;justify-content:space-between;gap:3mm}
.type-scale span{font-size:6.5pt;color:#858c80;min-width:33mm}
.display-type{font-size:18pt;color:[[P]]}
.h1-type{font-size:13pt;color:[[P]]}
.type-scale p{font-size:7.5pt;margin:0}
/* layout */
.layout-demo{background:#e9e3d7;border-radius:1.5mm;padding:4mm}
.layout-head{display:flex;justify-content:space-between;color:#748071;font-size:6.5pt}
.grid-12{display:grid;grid-template-columns:repeat(12,1fr);gap:1mm;margin:3mm 0;direction:ltr}
.grid-12 i{height:8mm;background:#c9d0c2;border-radius:1mm}
.layout-examples{display:grid;grid-template-columns:1.2fr .8fr;gap:2mm}
.layout-box{border:1px solid #c8cfc2;background:#f6f1e7;border-radius:1mm;padding:3mm;display:flex;flex-direction:column}
.layout-box span{font-size:6.5pt;color:#899183}
.layout-box b{font-size:10pt;color:[[P]]}
.layout-box small{font-size:6.5pt;color:#737a70}
.hero-layout{grid-row:span 2;justify-content:center;min-height:35mm}
.card-layout{grid-column:span 2}
/* pattern */
.pattern-board{display:grid;grid-template-columns:1.35fr .65fr;gap:3mm}
.pattern-main{background:[[D]];border-radius:1.5mm;min-height:68mm;position:relative;overflow:hidden}
.pattern-main svg{width:100%;height:100%;position:absolute;inset:0}
.pattern-title{position:absolute;right:4mm;top:4mm;color:[[ONP]];font-size:9pt;z-index:2}
.pattern-secondary{background:#e6e0d4;border-radius:1.5mm;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4mm}
.seed-grid{display:grid;grid-template-columns:repeat(5,5mm);gap:2mm;transform:rotate(45deg)}
.seed-grid i{width:3.5mm;height:5mm;border:1px solid #80917a;border-radius:90% 0 90% 0}
.pattern-secondary span{font-size:7pt;color:[[P]]}
.graphic-rules{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm;margin-top:4mm}
.graphic-rules div{border-top:1mm solid [[A]];padding-top:2mm}
.graphic-rules b{font-size:7.5pt;color:[[P]]}
.graphic-rules p{font-size:7pt;margin:1mm 0}
/* photo */
.photo-hero{height:60mm;border-radius:1.5mm;position:relative;overflow:hidden}
.photo-hero:after{content:"";position:absolute;inset:0;background:linear-gradient(270deg,rgba(25,62,52,.8),rgba(25,62,52,.05) 70%)}
.photo-hero div{position:absolute;z-index:2;right:5mm;top:6mm;color:white;font-size:16pt;font-weight:700}
.photo-rules{display:grid;grid-template-columns:1fr 1fr;gap:2mm;margin:3mm 0}
.photo-rules div{background:#e9e3d7;border-radius:1mm;padding:2.5mm 3mm}
.photo-rules b{font-size:7.5pt;color:[[P]]}
.photo-rules p{font-size:6.5pt;margin:1mm 0}
.do-dont{display:grid;grid-template-columns:1fr 1fr;gap:2.5mm}
.do,.dont{display:flex;flex-direction:column;padding:2.5mm;border-radius:1mm;font-size:7pt}
.do{background:#dfe8dd;color:#294f3d}.dont{background:#ecded6;color:#875246}
.do b,.dont b{margin-bottom:1mm}
/* packaging */
.pack-stage{display:flex;justify-content:center;gap:4mm;align-items:flex-end;padding:5mm;background:#e9e3d7;border-radius:2mm}
.pack{width:34mm;height:60mm;padding:3mm 2.5mm;position:relative;display:flex;flex-direction:column;align-items:center;text-align:center;border-radius:1mm;box-shadow:2mm 3mm 0 rgba(25,62,52,.12)}
.pack-top{font-family:Arial,sans-serif;font-size:5.5pt;letter-spacing:.05em}
.pack-logo{width:12mm;height:12mm;object-fit:contain;background:#fff;border-radius:1.5mm;padding:1mm;margin-top:2mm}
.pack strong{font-size:8.5pt;margin-top:2mm;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.pack small{font-size:6pt;line-height:1.7}
.pack-line{width:12mm;border-top:1px solid currentColor;opacity:.5;margin:2mm 0 1mm}
.three-rules{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm;margin-top:4mm}
.three-rules b{font-size:7.5pt;color:[[P]]}
.three-rules p{font-size:7pt;margin:1mm 0}
/* stationery */
.stationery{display:grid;grid-template-columns:1fr 1.05fr .7fr;gap:2.5mm;align-items:center;min-height:58mm}
.station-card,.station-letter,.station-envelope{box-shadow:0 2mm 5mm rgba(30,40,30,.12);border-radius:1mm;position:relative;overflow:hidden}
.station-card{height:34mm;padding:3mm}
.st-logo img{width:10mm;height:10mm;object-fit:contain;background:#fff;border-radius:1mm;padding:.6mm}
.st-logo b{font-size:8pt}
.st-name{font-size:9pt;margin-top:3mm}
.station-card small{font-size:6pt;opacity:.8}
.st-contact{position:absolute;bottom:2.5mm;left:3mm;direction:ltr;text-align:left;font-family:Arial,sans-serif;font-size:5.5pt;line-height:1.6}
.station-letter{height:44mm;background:#fffdf7;padding:3.5mm}
.letter-logo img{width:9mm;height:9mm;object-fit:contain}
.letter-logo b{font-size:7pt;color:[[P]]}
.letter-lines{display:grid;gap:2.5mm;margin-top:6mm}
.letter-lines i{height:1px;background:#e5e0d5;width:90%}
.letter-lines i:nth-child(2){width:75%}.letter-lines i:nth-child(4){width:62%}
.letter-footer{position:absolute;bottom:2.5mm;color:#80917a;font-size:6pt}
.station-envelope{height:34mm;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.5mm}
.station-envelope img{width:12mm;height:12mm;object-fit:contain}
.station-envelope span{font-size:6.5pt}
.mockup-photo{margin-top:3mm;border-radius:1.5mm;overflow:hidden}
.mockup-photo img{width:100%;display:block}
/* objects */
.real-grid{display:grid;grid-template-columns:1fr 1fr;gap:3mm}
.real-shot{margin:0;border:1px solid #dcd5c7;border-radius:1.5mm;overflow:hidden;background:#f4f1ea}
.real-shot img{width:100%;height:62mm;object-fit:contain;display:block}
.real-shot figcaption{padding:1.5mm 2.5mm;font-size:6.5pt;color:#7d857a;border-top:1px solid #e4dfd4}
.objects{display:grid;grid-template-columns:1fr 1fr 1fr;gap:5mm;align-items:end;justify-items:center;padding:3mm 0}
.object{display:flex;flex-direction:column;align-items:center;gap:2mm}
.object small{font-size:6.5pt;color:#7d857a}
.flag-object{position:relative}
.flag-pole{position:absolute;right:8mm;top:-2mm;width:1.2mm;height:46mm;background:#7d857a;border-radius:2mm}
.flag{width:32mm;height:22mm;margin-right:8mm;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1mm;clip-path:polygon(0 0,100% 4%,96% 50%,100% 96%,0 100%);box-shadow:0 2mm 4mm rgba(0,0,0,.15)}
.flag img{width:9mm;height:9mm;object-fit:contain;background:#fff;border-radius:1mm;padding:.8mm}
.tote img{width:11mm;height:11mm;object-fit:contain;background:#fff;border-radius:1mm;padding:.8mm}
.flag span{font-size:5.5pt;color:#fff}
.cup{width:24mm;height:27mm;border-radius:2mm 2mm 8mm 8mm;position:relative;display:flex;align-items:center;justify-content:center}
.cup img{width:11mm;height:11mm;object-fit:contain}
.cup-handle{position:absolute;left:-5mm;top:6mm;width:6mm;height:11mm;border:1.4mm solid currentColor;border-right:0;border-radius:5mm 0 0 5mm;color:inherit;opacity:.4}
.tote{width:28mm;height:32mm;border-radius:1mm;position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1mm;padding-top:4mm}
.tote-handle{position:absolute;top:-6mm;width:13mm;height:9mm;border:1.4mm solid currentColor;border-bottom:0;border-radius:6mm 6mm 0 0;opacity:.55}
.tote img{width:11mm;height:11mm;object-fit:contain}
.tote span{font-size:5.5pt;text-align:center;padding:0 2mm}
/* social */
.social-grid{display:grid;grid-template-columns:1fr 1fr;gap:3mm}
.post{height:58mm;border-radius:1.5mm;padding:3.5mm;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden}
.post span{font-family:Arial,sans-serif;font-size:6pt;letter-spacing:.08em;opacity:.85}
.post b{font-size:14pt;line-height:1.7}
.post small{font-size:6.5pt;opacity:.75;direction:ltr}
.social-logo{width:9mm;height:9mm;object-fit:contain}
/* web */
.web-mock{border:1px solid #d4cebf;border-radius:1.5mm;overflow:hidden;background:#fffdf8;box-shadow:0 2mm 5mm rgba(25,62,52,.08)}
.browser-bar{height:6mm;background:#e8e4d9;display:flex;align-items:center;gap:1mm;padding:0 2.5mm}
.browser-bar>span{width:1.5mm;height:1.5mm;border-radius:50%;background:#a8ad9f}
.browser-bar small{font-family:Arial,sans-serif;font-size:5.5pt;direction:ltr;margin:auto;color:#747d70}
.web-header{height:9mm;display:flex;align-items:center;gap:4mm;padding:0 3.5mm;border-bottom:1px solid #e8e4d9;font-size:6.5pt}
.web-logo{display:flex;align-items:center;gap:1.5mm;margin-left:auto}
.web-logo img{width:6mm;height:6mm;object-fit:contain}
.web-logo b{color:[[P]];font-size:8pt}
.web-hero{display:grid;grid-template-columns:1.2fr .8fr;align-items:center;padding:5mm 4mm;gap:3mm}
.web-hero small{font-size:6pt;opacity:.75}
.web-hero h3{font-size:13pt;color:inherit;margin:1mm 0}
.web-hero p{font-size:6.5pt;margin:1mm 0 2mm}
.web-hero i{font-style:normal;background:[[A]];color:[[INK]];padding:1.2mm 3mm;border-radius:999px;font-size:6.5pt}
.web-hero img{width:24mm;height:24mm;object-fit:contain;background:#fff;border-radius:2mm;padding:2mm;justify-self:center}
/* motion */
.motion-wave{display:flex;align-items:flex-end;gap:1.2mm;height:20mm;margin-top:3mm}
.motion-wave i{width:2mm;background:[[A]];border-radius:1mm;height:30%}
.motion-wave i:nth-child(2){height:70%}.motion-wave i:nth-child(3){height:100%}.motion-wave i:nth-child(4){height:55%}.motion-wave i:nth-child(5){height:80%}.motion-wave i:nth-child(6){height:40%}
.campaign-card{border-radius:2mm;padding:6mm;display:flex;flex-direction:column;gap:2mm;min-height:60mm;justify-content:center}
.campaign-card small{font-size:6.5pt;opacity:.8}
.campaign-card b{font-size:16pt;line-height:1.8}
.campaign-card span{font-size:7.5pt;opacity:.85}
.a11y-card{background:#ece6da;border-radius:1.5mm;padding:3mm;display:flex;flex-direction:column;gap:1mm;font-size:7.5pt}
.a11y-card b{color:[[P]];margin-bottom:1mm}
.asset-list{display:grid;gap:1.5mm}
.asset-list div{display:flex;gap:2mm;background:#ece6da;border-radius:1mm;padding:2mm 3mm;font-size:8pt}
.asset-list span{color:[[A]];font-weight:700}
/* ai */
.ai-rules{display:grid;gap:1.5mm}
.ai-rules div{display:grid;grid-template-columns:7mm 1fr;gap:2mm;background:#ece6da;border-radius:1mm;padding:2mm 3mm;align-items:center}
.ai-rules span{font-family:Arial,sans-serif;color:[[A]];font-weight:700;font-size:8pt;direction:ltr}
.ai-rules p{margin:0;font-size:7.5pt}
.ai-prompt{border-radius:1.5mm;padding:4mm;margin-top:4mm}
.ai-prompt span{font-size:6.5pt;opacity:.7}
.ai-prompt p{font-size:7.5pt;margin:1.5mm 0 0;line-height:2}
/* tokens */
.tokens{display:grid;grid-template-columns:1fr 1fr;gap:1.5mm}
.tokens div{display:flex;justify-content:space-between;background:#ece6da;border-radius:1mm;padding:2mm 3mm;font-size:7.5pt}
.tokens span{color:#7d857a}
.tokens b{color:[[P]];font-weight:700}
.final-check{background:[[P]];color:[[ONP]];border-radius:1.5mm;padding:4mm;margin-top:4mm;display:grid;gap:1.5mm}
.final-check span{font-size:7.5pt}
/* contact */
.contact-panel{border-radius:2mm;padding:10mm;display:flex;flex-direction:column;align-items:center;text-align:center;gap:2mm;min-height:130mm;justify-content:center}
.contact-panel img{width:26mm;height:26mm;object-fit:contain;background:#fff;border-radius:3mm;padding:3mm}
.contact-panel h3{font-size:20pt;color:inherit;margin:0}
.contact-panel p{margin:0;font-size:9pt;opacity:.85}
.contact-rows{display:grid;gap:1.5mm;margin-top:6mm;width:100%;max-width:110mm}
.contact-rows div{display:flex;justify-content:space-between;gap:4mm;border-bottom:1px solid rgba(255,255,255,.2);padding-bottom:1.5mm;font-size:8pt}
.contact-rows span{opacity:.7}
.contact-rows b{font-weight:700}
/* back */
.back-cover{padding:0;display:flex;align-items:center;justify-content:center;background:[[P]]}
.back-inner{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4mm;text-align:center;padding:20mm}
.back-inner img{width:32mm;height:32mm;object-fit:contain;background:#fff;border-radius:4mm;padding:4mm}
.back-inner h2{color:inherit;font-size:30pt;margin:0}
.back-inner p{font-size:11pt;color:[[A]];margin:0}
.back-rule{width:20mm;height:1mm;background:[[A]];border-radius:2mm;margin:4mm 0}
.back-inner span{font-size:7pt;opacity:.7}
.back-inner small{font-size:7pt;opacity:.55}
.back-num{position:absolute;bottom:8mm;left:16mm;font-family:Arial,sans-serif;font-size:7pt;opacity:.4;direction:ltr}
@media print{html,body{background:#fff}.sheet{margin:0;box-shadow:none}.sheet:last-child{page-break-after:auto}}
CSS
        );

        return str_replace(
            ['__REG__', '__BOLD__'],
            [$this->fontData('KalamehFaNum-Regular.woff2'), $this->fontData('KalamehFaNum-Bold.woff2')],
            $css
        );
    }

    private function validHex(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = strtoupper(trim($value));
        if (preg_match('/^#?[0-9A-F]{6}$/', $value)) {
            return '#'.ltrim($value, '#');
        }

        return null;
    }

    private function onColor(string $hex): string
    {
        return $this->contrast($hex, '#FFFFFF') >= $this->contrast($hex, '#282B27') ? '#FFFFFF' : '#282B27';
    }

    private function contrast(string $a, string $b): float
    {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);
        $light = max($la, $lb);
        $dark = min($la, $lb);

        return ($light + 0.05) / ($dark + 0.05);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        $f = function ($c) {
            return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
        };

        return 0.2126 * $f($r) + 0.7152 * $f($g) + 0.0722 * $f($b);
    }

    /** @return list<string> */
    private function splitItems(string $text): array
    {
        $parts = preg_split('/[،,؛;\n]+/u', $text) ?: [];

        return array_values(array_filter(array_map('trim', $parts)));
    }

    private function join(mixed $items, string $sep = '، '): string
    {
        if (! is_array($items)) {
            return (string) $items;
        }

        return implode($sep, array_values(array_filter(array_map(fn ($i) => is_scalar($i) ? trim((string) $i) : '', $items))));
    }

    private function firstOf(mixed $items): string
    {
        if (! is_array($items)) {
            return (string) $items;
        }
        $items = array_values(array_filter($items, fn ($i) => is_scalar($i) && trim((string) $i) !== ''));

        return $items === [] ? '' : (string) $items[0];
    }

    private function shorten(mixed $value, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', is_scalar($value) ? (string) $value : ''));

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit).'…' : $text;
    }

    private function restAfter(mixed $value, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', is_scalar($value) ? (string) $value : ''));

        return mb_strlen($text) > $limit ? mb_substr($text, $limit) : '';
    }

    private function eList(array $items, string $fallback = ''): string
    {
        $items = array_values(array_filter(array_map(fn ($i) => is_scalar($i) ? trim((string) $i) : '', $items)));

        return $items === [] ? e($fallback) : e(implode('، ', $items));
    }

    private function fa(string $value): string
    {
        return str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            $value
        );
    }

    private function persianDate(): string
    {
        try {
            return \Illuminate\Support\Carbon::now()->locale('fa')->isoFormat('D MMMM YYYY');
        } catch (\Throwable) {
            return now()->format('Y/m/d');
        }
    }

    private function fontData(string $file): string
    {
        $path = public_path('fonts/'.$file);

        return is_file($path) ? base64_encode((string) file_get_contents($path)) : '';
    }

    private function downscaledDataUri(string $path, int $maxWidth): string
    {
        if (! is_file($path) || ! function_exists('imagecreatetruecolor')) {
            return 'data:image/png;base64,'.base64_encode((string) @file_get_contents($path));
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image) {
            return 'data:image/png;base64,'.base64_encode((string) @file_get_contents($path));
        }

        $width = imagesx($image);
        $height = imagesy($image);
        if ($width <= $maxWidth) {
            ob_start();
            imagepng($image);
            $bytes = (string) ob_get_clean();

            return 'data:image/png;base64,'.base64_encode($bytes);
        }

        $newWidth = $maxWidth;
        $newHeight = (int) round($height * ($maxWidth / $width));
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagepng($resized);
        $bytes = (string) ob_get_clean();

        return 'data:image/png;base64,'.base64_encode($bytes);
    }

    private function logoDataUri(BrandKit $kit): ?string
    {
        if (! $kit->selected_logo_asset_id) {
            return null;
        }

        $asset = MediaAsset::find($kit->selected_logo_asset_id);
        if (! $asset) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($asset->disk_path)) {
            return null;
        }

        return 'data:'.($asset->mime ?: 'image/png').';base64,'.base64_encode((string) $disk->get($asset->disk_path));
    }

    private function mockupDataUri(BrandKit $kit): ?string
    {
        $path = $kit->mockup_path;
        if (! $path) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) $disk->get($path));
    }

    private function safe(mixed $value): string
    {
        return e(is_array($value) ? implode('، ', array_filter($value, 'is_scalar')) : (string) $value);
    }

    private function list(array $items): string
    {
        $items = array_values(array_filter(array_map(function ($item) {
            if (is_array($item)) {
                return (string) ($item['value'] ?? $this->safe($item['label'] ?? ''));
            }

            return (string) $item;
        }, $items)));

        return $items === [] ? '' : '• '.implode('<br>• ', array_map('e', $items));
    }

    private function archetype(array $archetype): string
    {
        if ($archetype === []) {
            return '';
        }

        return '<strong>'.e((string) ($this->safe($archetype['primary'] ?? ''))).'</strong>'
            .(isset($archetype['secondary']) ? ' + '.e((string) $archetype['secondary']) : '')
            .'<br>'.e((string) ($this->safe($archetype['reason'] ?? '')));
    }

    private function logo(string $status, string $rules): string
    {
        return ($status ? 'وضعیت: '.e($status).'<br>' : '').e($rules);
    }

    private function contactBlock(array $contact): string
    {
        $rows = [];

        foreach ([
            'phone' => 'تلفن',
            'email' => 'ایمیل',
            'website' => 'وب‌سایت',
            'address' => 'آدرس',
        ] as $key => $label) {
            if (! empty($contact[$key])) {
                $rows[] = '<strong>'.$label.':</strong> <span dir="ltr" style="unicode-bidi:isolate">'.e((string) $contact[$key]).'</span>';
            }
        }

        $socials = array_values(array_filter(array_map(
            fn ($value) => trim((string) $value),
            (array) ($contact['socials'] ?? [])
        )));
        if ($socials !== []) {
            $links = array_map(
                fn (string $value) => '<span dir="ltr" style="unicode-bidi:isolate">'.e(str_starts_with($value, '@') ? $value : '@'.$value).'</span>',
                $socials
            );
            $rows[] = '<strong>شبکه‌های اجتماعی:</strong> '.implode('، ', $links);
        }

        return $rows === [] ? '<span class="muted">اطلاعات تماس تکمیل نشده است.</span>' : implode('<br>', $rows);
    }

    private function typography(array $fonts): string
    {
        if ($fonts === []) {
            return '';
        }

        $heading = $this->safe($fonts['heading'] ?? '');
        $body = $this->safe($fonts['body'] ?? '');
        $style = $fonts['style'] ?? [];
        $scale = $fonts['scale'] ?? [];

        return 'تیتر: '.e($heading).'<br>متن: '.e($body).'<br>سبک: '.$this->list((array) $style).'<br>مقیاس: '.e(implode('، ', (array) $scale));
    }
}
