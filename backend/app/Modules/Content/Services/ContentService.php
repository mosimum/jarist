<?php

namespace App\Modules\Content\Services;

use App\Models\ContentItem;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\User;
use App\Services\ModelGatewayService;
use Illuminate\Support\Str;

class ContentService
{
    public function __construct(private readonly ModelGatewayService $gateway) {}

    public function generate(string $organizationId, ?Project $project, ?User $user, string $prompt): ContentItem
    {
        $topic = $this->extractTopic($prompt, $project);
        $keyword = $this->resolveKeyword($project, $topic);

        $brandVoice = $project?->brand['voice'] ?? 'ساده، صمیمی و حرفه‌ای';
        $audience = $project?->audience ?: ($project?->industry ? 'مخاطبان '.$project->industry : 'مخاطبان هدف');
        $projectName = $project?->name ?? 'کسب‌وکار شما';

        $ai = $this->aiDraft($topic, $projectName, $audience, $brandVoice, $keyword, $prompt, $project);

        $title = $ai['title'] ?? $this->buildTitle($topic, $projectName);
        $metaTitle = $ai['meta_title'] ?? mb_substr($title.' | '.$projectName, 0, 60);
        $metaDescription = $ai['meta_description'] ?? mb_substr('راهنمای کامل '.$topic.' برای '.$audience.'؛ نکات کاربردی، اشتباهات رایج و گام‌های اجرایی از '.$projectName.'.', 0, 158);
        $body = $ai['body'] ?? $this->buildBody($topic, $projectName, $audience, $brandVoice, $keyword);
        $brief = $ai['brief'] ?? $this->buildBrief($topic, $audience, $keyword);

        $score = $this->qualityScore($title, $body, $metaDescription, $keyword);

        $item = ContentItem::create([
            'organization_id' => $organizationId,
            'project_id' => $project?->id,
            'keyword_id' => $keyword?->id,
            'title' => $title,
            'slug' => Str::slug($title) ?: 'article-'.Str::lower(Str::random(6)),
            'type' => 'article',
            'status' => 'review',
            'brief' => $brief,
            'body' => $body,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
            'score' => $score,
            'sources' => [
                ['label' => 'بریف پروژه', 'note' => 'بر اساس اطلاعات ثبت‌شدهٔ پروژه و مخاطب هدف'],
                ['label' => 'کلمهٔ کلیدی', 'note' => $keyword?->keyword ?? $topic],
            ],
            'meta' => [
                'generated_from' => mb_substr($prompt, 0, 500),
                'ai_generated' => $ai !== null,
            ],
        ]);

        if ($keyword) {
            $keyword->update(['status' => 'in_content']);
        }

        return $item;
    }

    private function aiDraft(string $topic, string $projectName, string $audience, string $voice, ?Keyword $keyword, string $prompt, ?Project $project = null): ?array
    {
        $keywordText = $keyword?->keyword ?? $topic;
        $kit = $project ? \App\Models\BrandKit::where('project_id', $project->id)->latest()->first() : null;

        $brandContext = '';
        if ($kit) {
            $brandContext = implode("\n", [
                'Tagline: '.($kit->tagline ?? ''),
                'Positioning: '.($kit->positioning ?? ''),
                'Values: '.implode('، ', $kit->values ?? []),
                'Palette: '.json_encode($kit->palette ?? [], JSON_UNESCAPED_UNICODE),
                'Voice: '.($kit->voice ?? $voice),
            ]);
        }

        $system = implode("\n", [
            'تو نویسندهٔ ارشد محتوای فارسی و متخصص سئو هستی.',
            'خروجی باید فقط JSON معتبر باشد؛ بدون توضیح اضافه و بدون بلوک کد.',
            'از آمار یا ادعای ساختگی استفاده نکن. اگر منبعی نداری، ادعای عددی ننویس.',
            'ساختار: تیتر، مقدمه، چرا مهم است، نکات کلیدی، گام‌های اجرایی، اشتباهات رایج، پرسش‌های متداول، جمع‌بندی.',
        ]);

        $user = implode("\n", [
            'نام کسب‌وکار: '.$projectName,
            'مخاطب: '.$audience,
            'لحن برند: '.$voice,
            'کلمهٔ کلیدی اصلی: '.$keywordText,
            'درخواست کاربر: '.$prompt,
            'موضوع نهایی: '.$topic,
            '',
            $brandContext,
            '',
            'JSON با این کلیدها برگردان:',
            '{"title": "...", "meta_title": "...", "meta_description": "...", "brief": "...", "body": "..."}',
            'body باید مارک‌داون فارسی و بین ۸۰۰ تا ۱۲۰۰ کلمه باشد و حداقل ۵ تیتر H2 داشته باشد.',
        ]);

        try {
            $result = $this->gateway->chat('content_draft', [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ], ['max_tokens' => 12000, 'temperature' => 0.6, 'reasoning_effort' => 'low']);

            $json = $this->parseJson($result['content']);

            if (! is_array($json) || empty($json['title']) || empty($json['body'])) {
                \Illuminate\Support\Facades\Log::warning('AI content JSON invalid', ['sample' => mb_substr($result['content'], 0, 500)]);

                return null;
            }

            return [
                'title' => mb_substr((string) $json['title'], 0, 120),
                'meta_title' => mb_substr((string) ($json['meta_title'] ?? $json['title']), 0, 65),
                'meta_description' => mb_substr((string) ($json['meta_description'] ?? ''), 0, 170),
                'brief' => (string) ($json['brief'] ?? ''),
                'body' => (string) $json['body'],
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::info('AI content draft failed, using template', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function parseJson(string $content): ?array
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $content) ?? $content;

        $decoded = json_decode($content, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($content, '{');
        $end = strrpos($content, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($content, $start, $end - $start + 1), true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function extractTopic(string $prompt, ?Project $project): string
    {
        $clean = trim(preg_replace('/^(یک |یه )?(مقاله|محتوا|پست|متن)\s*(برای|درباره|در مورد)?\s*/u', '', $prompt) ?? $prompt);
        $clean = trim(preg_replace('/\s+(بنویس|بساز|تولید کن|بنویسید).*$/u', '', $clean) ?? $clean);

        if ($clean === '' || mb_strlen($clean) < 3) {
            $clean = $project?->industry ? 'راهنمای '.$project->industry : 'راهنمای رشد کسب‌وکار';
        }

        return mb_substr($clean, 0, 120);
    }

    private function resolveKeyword(?Project $project, string $topic): ?Keyword
    {
        if (! $project) {
            return null;
        }

        return Keyword::where('project_id', $project->id)
            ->where(fn ($q) => $q->where('keyword', 'like', '%'.$topic.'%')->orWhere('keyword', $topic))
            ->orderByDesc('opportunity')
            ->first();
    }

    private function buildTitle(string $topic, string $projectName): string
    {
        return mb_substr($topic.' — راهنمای کامل و کاربردی', 0, 70);
    }

    private function buildBrief(string $topic, string $audience, ?Keyword $keyword): string
    {
        return implode("\n", [
            'موضوع: '.$topic,
            'مخاطب: '.$audience,
            'کلمهٔ کلیدی اصلی: '.($keyword?->keyword ?? $topic),
            'هدف: آموزش، پاسخ به سؤال مخاطب و هدایت به اقدام',
            'ساختار: مقدمه، اهمیت موضوع، نکات کلیدی، گام‌های اجرایی، اشتباهات رایج، پرسش‌های متداول',
        ]);
    }

    private function buildBody(string $topic, string $projectName, string $audience, string $voice, ?Keyword $keyword): string
    {
        $kw = $keyword?->keyword ?? $topic;

        return <<<MD
# {$topic}

اگر از {$audience} هستید و به دنبال یک راهنمای روشن دربارهٔ {$kw} می‌گردید، این متن برای شما نوشته شده است. هدف ما این است که بدون پیچیدگی، تصویر کامل و قابل اجرایی از موضوع بدهیم. لحن این راهنما {$voice} است و همهٔ پیشنهادها با شرایط واقعی کسب‌وکارها تنظیم شده‌اند.

## چرا این موضوع مهم است؟

{$kw} فقط یک انتخاب تاکتیکی نیست؛ روی اعتماد مخاطب، هزینهٔ جذب و کیفیت نتیجه اثر می‌گذارد. بسیاری از کسب‌وکارها بدون شناخت دقیق موضوع شروع می‌کنند و بعد از چند ماه متوجه می‌شوند منابع‌شان جای درستی خرج نشده است. نگاه درست این است که ابتدا وضعیت فعلی را اندازه بگیریم، بعد اولویت‌ها را مشخص کنیم و سپس قدم‌به‌قدم اجرا کنیم.

## نکات کلیدی که باید بدانید

1. **شروع از داده، نه حدس.** قبل از هر تغییری، وضعیت فعلی را ثبت کنید: چه چیزی کار می‌کند، چه چیزی نه و چرا.
2. **تمرکز روی یک هدف مشخص.** تلاش برای بهبود همه‌چیز هم‌زمان، معمولاً نتیجهٔ هیچ‌چیز را بهبود نمی‌دهد.
3. **کیفیت قبل از حجم.** یک خروجی دقیق و کامل، ارزش بیشتری از چند خروجی سطحی دارد.
4. **بازبینی منظم.** نتیجه‌ها را در بازه‌های کوتاه بررسی کنید و بر اساس شواهد تصمیم بگیرید.
5. **مستندسازی.** هر تصمیم را با دلیل ثبت کنید تا تیم بعدی بداند چرا این مسیر انتخاب شده است.

## گام‌های اجرایی

### گام اول: ارزیابی وضعیت
فهرستی از دارایی‌های فعلی بسازید: صفحات، محتوا، کانال‌ها و داده‌های موجود. مشخص کنید کدام بخش بیشترین اثر را روی نتیجه دارد.

### گام دوم: تعیین اولویت
موارد را بر اساس اثر و سختی اجرا دسته‌بندی کنید. کارهایی که اثر زیاد و اجرای ساده دارند، اول انجام می‌شوند.

### گام سوم: اجرای کنترل‌شده
هر تغییر را کوچک اجرا کنید و نتیجه را اندازه بگیرید. تغییرهای بزرگ و هم‌زمان، تشخیص علت را سخت می‌کنند.

### گام چهارم: اندازه‌گیری و اصلاح
شاخص‌های اصلی را انتخاب کنید و در بازه‌های منظم ثبت کنید. اگر شاخص حرکت نکرد، فرض را بازبینی کنید؛ نه اینکه فقط تلاش را بیشتر کنید.

## اشتباهات رایج

- کپی کردن مسیر رقبا بدون توجه به منابع و مخاطب خودتان.
- تولید محتوا یا تغییر فنی بدون هدف مشخص و بدون شاخص.
- رها کردن کار در نیمهٔ راه و شروع دوباره از صفر.
- نادیده گرفتن بازخورد واقعی مخاطب و تکیه بر سلیقهٔ شخصی.

## چگونه از {$projectName} کمک بگیریم؟

{$projectName} می‌تواند این مسیر را برای شما ساده‌تر کند: از بررسی وضعیت و اولویت‌بندی تا اجرا و اندازه‌گیری. همهٔ تغییرها با شاهد، هزینهٔ مشخص و امکان بازگشت انجام می‌شوند تا کنترل کامل در دست شما باشد.

## پرسش‌های متداول

**چه مدت طول می‌کشد نتیجه ببینیم؟**
بسته به وضعیت اولیه و میزان رقابت، معمولاً چند هفته تا چند ماه. اما اولین بهبودهای قابل اندازه‌گیری معمولاً زودتر دیده می‌شوند.

**آیا باید همه‌چیز را هم‌زمان انجام دهیم؟**
نه. اولویت‌بندی بر اساس اثر، بهترین راه است. انجام هم‌زمان همه‌چیز معمولاً کیفیت را پایین می‌آورد.

**از کجا شروع کنیم؟**
با یک ارزیابی کوتاه از وضعیت فعلی و انتخاب یک هدف مشخص برای ۳۰ روز آینده.

## جمع‌بندی

{$kw} زمانی نتیجه می‌دهد که با داده شروع شود، اولویت داشته باشد و مستمر اندازه‌گیری شود. اگر این چرخه را حفظ کنید، هر دور بهتر از دور قبل خواهد بود.
MD;
    }

    private function qualityScore(string $title, string $body, string $metaDescription, ?Keyword $keyword): int
    {
        $score = 40;

        if (mb_strlen($title) >= 30 && mb_strlen($title) <= 65) {
            $score += 10;
        }
        if (mb_strlen($metaDescription) >= 100 && mb_strlen($metaDescription) <= 170) {
            $score += 10;
        }

        $words = count(preg_split('/\s+/u', trim($body)) ?: []);
        if ($words >= 600) {
            $score += 15;
        } elseif ($words >= 300) {
            $score += 8;
        }

        if (substr_count($body, '## ') >= 4) {
            $score += 10;
        }
        if ($keyword && str_contains($body, $keyword->keyword)) {
            $score += 10;
        }
        if (str_contains($body, 'پرسش‌های متداول')) {
            $score += 5;
        }

        return min(100, $score);
    }
}
