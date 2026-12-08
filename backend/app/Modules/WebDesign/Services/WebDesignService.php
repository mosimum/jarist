<?php

namespace App\Modules\WebDesign\Services;

use App\Models\Project;
use App\Models\WebPage;
use App\Models\WebProject;
use Illuminate\Support\Str;

class WebDesignService
{
    public function generate(Project $project, string $prompt): WebProject
    {
        $type = $project->type;

        $sitemap = match ($type) {
            'shop' => [
                ['title' => 'صفحهٔ اصلی', 'slug' => 'home', 'purpose' => 'معرفی ارزش پیشنهادی و محصولات پرفروش'],
                ['title' => 'فروشگاه', 'slug' => 'shop', 'purpose' => 'فهرست محصولات با فیلتر'],
                ['title' => 'درباره ما', 'slug' => 'about', 'purpose' => 'اعتمادسازی و معرفی تیم'],
                ['title' => 'تماس', 'slug' => 'contact', 'purpose' => 'فرم تماس و اطلاعات ارتباط'],
                ['title' => 'بلاگ', 'slug' => 'blog', 'purpose' => 'جذب ترافیک ارگانیک'],
            ],
            'clinic' => [
                ['title' => 'صفحهٔ اصلی', 'slug' => 'home', 'purpose' => 'معرفی خدمات و رزرو'],
                ['title' => 'خدمات', 'slug' => 'services', 'purpose' => 'شرح خدمات و قیمت'],
                ['title' => 'درباره پزشک', 'slug' => 'about', 'purpose' => 'اعتماد و تخصص'],
                ['title' => 'رزرو نوبت', 'slug' => 'booking', 'purpose' => 'فرم رزرو'],
                ['title' => 'تماس', 'slug' => 'contact', 'purpose' => 'آدرس و شماره'],
            ],
            default => [
                ['title' => 'صفحهٔ اصلی', 'slug' => 'home', 'purpose' => 'ارزش پیشنهادی و اقدام اصلی'],
                ['title' => 'خدمات', 'slug' => 'services', 'purpose' => 'شرح خدمات'],
                ['title' => 'درباره ما', 'slug' => 'about', 'purpose' => 'معرفی و اعتماد'],
                ['title' => 'نمونه کارها', 'slug' => 'portfolio', 'purpose' => 'شاهد اجتماعی'],
                ['title' => 'تماس', 'slug' => 'contact', 'purpose' => 'فرم تماس'],
            ],
        };

        $brand = $project->brand ?? [];
        $palette = $brand['palette'] ?? ['primary' => '#C7F464', 'graphite' => '#202522', 'soft' => '#F7F9F6'];

        $webProject = WebProject::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'name' => 'سایت '.$project->name,
            'status' => 'brief',
            'brief' => $prompt,
            'sitemap' => $sitemap,
            'style_options' => [
                'direction' => 'مینیمال، تایپوگرافی درشت، فضای سفید کافی',
                'palette' => $palette,
                'radius' => '18px',
            ],
        ]);

        foreach (array_slice($sitemap, 0, 4) as $page) {
            WebPage::create([
                'web_project_id' => $webProject->id,
                'title' => $page['title'],
                'slug' => $page['slug'],
                'status' => 'draft',
                'content' => $this->pageHtml($page, $project, $palette),
                'blocks' => [
                    ['type' => 'hero', 'title' => $project->name, 'subtitle' => $brand['tagline'] ?? $project->audience],
                    ['type' => 'features', 'items' => ['شفافیت', 'سرعت', 'پشتیبانی']],
                    ['type' => 'cta', 'label' => 'شروع کنیم'],
                ],
                'meta' => [
                    'seo_title' => $page['title'].' | '.$project->name,
                    'seo_description' => mb_substr($page['purpose'].' — '.$project->name, 0, 155),
                ],
            ]);
        }

        $webProject->update(['status' => 'review']);

        return $webProject;
    }

    private function pageHtml(array $page, Project $project, array $palette): string
    {
        $primary = $palette['primary'] ?? '#C7F464';
        $name = e($project->name);
        $title = e($page['title']);

        return <<<HTML
<section class="hero">
  <h1>{$title}</h1>
  <p>{$name} — {$page['purpose']}</p>
  <a class="cta" href="#contact">شروع کنیم</a>
</section>
<section class="features">
  <h2>چرا {$name}؟</h2>
  <ul>
    <li>شفافیت کامل در قیمت و مراحل</li>
    <li>پاسخ سریع و پشتیبانی واقعی</li>
    <li>نتیجهٔ قابل اندازه‌گیری</li>
  </ul>
</section>
<style>
  .hero { padding: 64px 24px; background: {$primary}; color: #202522; }
  .hero h1 { font-size: 40px; margin: 0 0 12px; }
  .cta { display:inline-block; margin-top:16px; padding:12px 24px; border-radius:999px; background:#202522; color:#fff; text-decoration:none; }
  .features { padding: 40px 24px; display:grid; gap:12px; }
</style>
HTML;
    }
}
