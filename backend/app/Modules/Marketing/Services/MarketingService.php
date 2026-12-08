<?php

namespace App\Modules\Marketing\Services;

use App\Models\Campaign;
use App\Models\CampaignAsset;
use App\Models\Project;

class MarketingService
{
    public function generate(Project $project, string $prompt): Campaign
    {
        $audience = $project->audience ?: 'مخاطبان هدف';
        $industry = $project->industry ?: 'کسب‌وکار';
        $goal = str_contains($prompt, 'فروش') ? 'افزایش فروش' : (str_contains($prompt, 'سرنخ') ? 'جذب سرنخ' : 'رشد آگاهی از برند');

        $channels = [
            ['key' => 'instagram', 'name' => 'اینستاگرام', 'share' => 40, 'role' => 'آگاهی و اعتماد'],
            ['key' => 'google', 'name' => 'جست‌وجوی گوگل', 'share' => 35, 'role' => 'تقاضای فعال'],
            ['key' => 'telegram', 'name' => 'تلگرام', 'share' => 15, 'role' => 'نگهداشت و اطلاع‌رسانی'],
            ['key' => 'email', 'name' => 'ایمیل/پیامک', 'share' => 10, 'role' => 'بازگشت مشتری'],
        ];

        $plan = [
            'objective' => $goal,
            'audience' => [
                'primary' => $audience,
                'insight' => 'مخاطب به شاهد واقعی و قیمت شفاف واکنش مثبت نشان می‌دهد.',
                'segments' => ['تازه‌آشنا', 'در حال بررسی', 'مشتری قبلی'],
            ],
            'channels' => $channels,
            'calendar' => [
                ['week' => 1, 'focus' => 'آگاهی', 'actions' => ['انتشار محتوای معرفی', 'بهینه‌سازی صفحهٔ فرود']],
                ['week' => 2, 'focus' => 'اعتماد', 'actions' => ['انتشار نمونه کار/نظر مشتری', 'ویدیوی کوتاه']],
                ['week' => 3, 'focus' => 'تبدیل', 'actions' => ['پیشنهاد محدود', 'بازاریابی پیامکی به مشتریان قبلی']],
                ['week' => 4, 'focus' => 'نگهداشت', 'actions' => ['گزارش نتیجه', 'بازبینی کانال‌ها']],
            ],
            'kpis' => [
                ['key' => 'reach', 'label' => 'دسترسی', 'target' => 'رشد ۲۵٪'],
                ['key' => 'ctr', 'label' => 'نرخ کلیک', 'target' => 'بالای ۲٪'],
                ['key' => 'leads', 'label' => 'سرنخ', 'target' => '۱۵ سرنخ در ماه'],
                ['key' => 'cac', 'label' => 'هزینهٔ جذب', 'target' => 'کاهش ۱۵٪'],
            ],
            'guardrails' => ['تأیید بودجه قبل از اجرا', 'منبع برای هر ادعا', 'گزارش شفاف هزینه'],
        ];

        $campaign = Campaign::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'name' => 'کمپین '.$goal.' — '.$project->name,
            'objective' => $goal,
            'status' => 'planned',
            'budget_toman' => 0,
            'channels' => $channels,
            'audience' => $plan['audience'],
            'starts_on' => now()->startOfWeek()->toDateString(),
            'ends_on' => now()->addWeeks(4)->toDateString(),
            'plan' => $plan,
        ]);

        CampaignAsset::create([
            'campaign_id' => $campaign->id,
            'type' => 'copy',
            'title' => 'متن معرفی برای اینستاگرام',
            'content' => $this->instagramCopy($project, $audience),
            'status' => 'draft',
        ]);

        CampaignAsset::create([
            'campaign_id' => $campaign->id,
            'type' => 'email',
            'title' => 'ایمیل بازگشت مشتری',
            'content' => $this->emailCopy($project),
            'status' => 'draft',
        ]);

        return $campaign;
    }

    private function instagramCopy(Project $project, string $audience): string
    {
        return implode("\n\n", [
            $project->name.' — '.($project->brand['tagline'] ?? 'ساده، شفاف، قابل اتکا'),
            'اگر از '.$audience.' هستید و دنبال '.($project->industry ?: 'راهکار درست').' هستید، این را بخوانید:',
            'ما مسیر را شفاف می‌کنیم؛ از ارزیابی اولیه تا اجرا و اندازه‌گیری نتیجه.',
            'برای شروع، همین حالا پیام بدهید.',
            '#'.$this->hashtag($project->industry ?: 'کسب‌وکار'),
        ]);
    }

    private function emailCopy(Project $project): string
    {
        return implode("\n", [
            'سلام،',
            '',
            'مدتی است از '.$project->name.' خرید نکرده‌اید. برای اینکه انتخاب راحت‌تری داشته باشید، یک پیشنهاد کوتاه داریم.',
            '',
            'اگر سؤالی دارید، همین ایمیل را پاسخ دهید؛ سریع جواب می‌دهیم.',
            '',
            $project->name,
        ]);
    }

    private function hashtag(string $text): string
    {
        return preg_replace('/\s+/u', '_', trim($text)) ?: 'business';
    }
}
