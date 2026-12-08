<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            // SEO
            ['key' => 'seo_starter', 'name' => 'سئو — شروع', 'tool' => 'seo', 'price_toman' => 2500000, 'period' => 'monthly', 'credits' => 500, 'sort' => 10, 'features' => ['۱ پروژه / ۱ سایت', 'پژوهش کلمات و ۴ مقاله', 'اتصال Search Console', 'گزارش ماهانه']],
            ['key' => 'seo_pro', 'name' => 'سئو — حرفه‌ای', 'tool' => 'seo', 'price_toman' => 7500000, 'period' => 'monthly', 'credits' => 2000, 'sort' => 11, 'is_featured' => true, 'features' => ['۳ پروژه / ۳ سایت', '۱۵ مقاله و بازسازی', 'تحلیل رقبا', 'پایش رتبه']],
            ['key' => 'seo_agency', 'name' => 'سئو — آژانس', 'tool' => 'seo', 'price_toman' => 18000000, 'period' => 'monthly', 'credits' => 6000, 'sort' => 12, 'features' => ['۱۰ پروژه / ۱۰ سایت', 'گزارش وایت‌لیبل', '۵ کاربر', 'مدیریت چند مشتری']],

            // Optimize
            ['key' => 'optimize_basic', 'name' => 'بهینه‌سازی — پایه', 'tool' => 'optimize', 'price_toman' => 1800000, 'period' => 'monthly', 'credits' => 300, 'sort' => 20, 'features' => ['۱ سایت', 'بررسی فنی ماهانه', 'اصلاح متا و alt', 'گزارش قبل/بعد']],
            ['key' => 'optimize_pro', 'name' => 'بهینه‌سازی — حرفه‌ای', 'tool' => 'optimize', 'price_toman' => 5500000, 'period' => 'monthly', 'credits' => 1200, 'sort' => 21, 'is_featured' => true, 'features' => ['۳ سایت', 'بررسی هفتگی', 'Core Web Vitals', 'بهینه‌سازی محصولات']],
            ['key' => 'optimize_agency', 'name' => 'بهینه‌سازی — آژانس', 'tool' => 'optimize', 'price_toman' => 14000000, 'period' => 'monthly', 'credits' => 4000, 'sort' => 22, 'features' => ['۱۰ سایت', 'گزارش وایت‌لیبل', '۵ کاربر', 'پایش پیوسته']],

            // Care
            ['key' => 'care_basic', 'name' => 'پشتیبانی — پایه', 'tool' => 'care', 'price_toman' => 1500000, 'period' => 'monthly', 'credits' => 200, 'sort' => 30, 'features' => ['۱ سایت', 'پایش uptime و SSL', 'بکاپ', 'تیکت']],
            ['key' => 'care_pro', 'name' => 'پشتیبانی — حرفه‌ای', 'tool' => 'care', 'price_toman' => 4500000, 'period' => 'monthly', 'credits' => 800, 'sort' => 31, 'is_featured' => true, 'features' => ['۳ سایت', 'اقدام امن با تأیید', 'SLA', 'گزارش ارزش']],
            ['key' => 'care_agency', 'name' => 'پشتیبانی — آژانس', 'tool' => 'care', 'price_toman' => 12000000, 'period' => 'monthly', 'credits' => 3000, 'sort' => 32, 'features' => ['۱۰ سایت', 'چند مشتری', 'اولویت اضطراری', 'گزارش وایت‌لیبل']],

            // Content
            ['key' => 'content_basic', 'name' => 'محتوا — ماهانه پایه', 'tool' => 'content', 'price_toman' => 3000000, 'period' => 'monthly', 'credits' => 700, 'sort' => 40, 'features' => ['۴ مقاله', 'سئوی محتوا', 'تصویر', 'تقویم محتوا']],
            ['key' => 'content_growth', 'name' => 'محتوا — رشد', 'tool' => 'content', 'price_toman' => 7000000, 'period' => 'monthly', 'credits' => 1800, 'sort' => 41, 'is_featured' => true, 'features' => ['۱۲ مقاله', 'پک شبکه‌های اجتماعی', 'لینک داخلی', 'گزارش']],
            ['key' => 'content_studio', 'name' => 'محتوا — استودیو', 'tool' => 'content', 'price_toman' => 15000000, 'period' => 'monthly', 'credits' => 4000, 'sort' => 42, 'features' => ['محتوای کامل', 'ویدیوی کوتاه', 'کمپین', 'مدیریت']],

            // Branding
            ['key' => 'branding_base', 'name' => 'برندینگ — پایه', 'tool' => 'branding', 'price_toman' => 8000000, 'period' => 'project', 'credits' => 1200, 'sort' => 50, 'features' => ['لوگو', 'پالت رنگ', 'تایپوگرافی', 'فایل تحویل']],
            ['key' => 'branding_full', 'name' => 'برندینگ — هویت کامل', 'tool' => 'branding', 'price_toman' => 18000000, 'period' => 'project', 'credits' => 2500, 'sort' => 51, 'is_featured' => true, 'features' => ['همهٔ موارد پایه', 'لحن برند', 'راهنمای برند', 'کاربردهای نمونه']],
            ['key' => 'branding_enterprise', 'name' => 'برندینگ — سازمانی', 'tool' => 'branding', 'price_toman' => 35000000, 'period' => 'project', 'credits' => 5000, 'sort' => 52, 'features' => ['هویت کامل', 'سیستم بصری', 'قالب‌های محتوا', 'جلسهٔ انتقال']],

            // Web
            ['key' => 'web_base', 'name' => 'طراحی سایت — پایه', 'tool' => 'web', 'price_toman' => 15000000, 'period' => 'project', 'credits' => 2000, 'sort' => 60, 'features' => ['۵ صفحه', 'طراحی اختصاصی', 'ریسپانسیو', 'فرم تماس']],
            ['key' => 'web_pro', 'name' => 'طراحی سایت — حرفه‌ای', 'tool' => 'web', 'price_toman' => 30000000, 'period' => 'project', 'credits' => 4000, 'sort' => 61, 'is_featured' => true, 'features' => ['۱۰ صفحه', 'بلاگ', 'تحلیل', 'بهینه‌سازی سرعت']],
            ['key' => 'web_shop', 'name' => 'طراحی سایت — فروشگاهی', 'tool' => 'web', 'price_toman' => 60000000, 'period' => 'project', 'credits' => 8000, 'sort' => 62, 'features' => ['فروشگاه', 'درگاه پرداخت', 'محصولات', 'آموزش']],

            // Marketing
            ['key' => 'marketing_start', 'name' => 'مارکتینگ — شروع', 'tool' => 'marketing', 'price_toman' => 4000000, 'period' => 'monthly', 'credits' => 900, 'sort' => 70, 'features' => ['تحلیل رقبا', 'مخاطب', 'یک کانال', 'گزارش']],
            ['key' => 'marketing_growth', 'name' => 'مارکتینگ — رشد', 'tool' => 'marketing', 'price_toman' => 9000000, 'period' => 'monthly', 'credits' => 2200, 'sort' => 71, 'is_featured' => true, 'features' => ['سه کانال', 'کمپین', 'قیف', 'بهینه‌سازی']],
            ['key' => 'marketing_agency', 'name' => 'مارکتینگ — آژانس', 'tool' => 'marketing', 'price_toman' => 18000000, 'period' => 'monthly', 'credits' => 4500, 'sort' => 72, 'features' => ['چند پروژه', 'وایت‌لیبل', 'گزارش پیشرفته', 'مشاوره']],

            // Workflow
            ['key' => 'workflow_single', 'name' => 'ورک‌فلو — یک', 'tool' => 'workflow', 'price_toman' => 2000000, 'period' => 'monthly', 'credits' => 400, 'sort' => 80, 'features' => ['۱ ورک‌فلو', 'اتصال ابزار', 'اجرا', 'گزارش']],
            ['key' => 'workflow_business', 'name' => 'ورک‌فلو — کسب‌وکار', 'tool' => 'workflow', 'price_toman' => 5000000, 'period' => 'monthly', 'credits' => 1200, 'sort' => 81, 'is_featured' => true, 'features' => ['۵ ورک‌فلو', 'چند ابزار', 'تأیید', 'پشتیبانی']],
            ['key' => 'workflow_agency', 'name' => 'ورک‌فلو — آژانس', 'tool' => 'workflow', 'price_toman' => 12000000, 'period' => 'monthly', 'credits' => 3000, 'sort' => 82, 'features' => ['چند مشتری', 'سفارشی‌سازی', 'وایت‌لیبل', 'مشاوره']],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['key' => $plan['key']], $plan);
        }
    }
}
