<?php

namespace Database\Seeders;

use App\Models\ToolRegistry;
use Illuminate\Database\Seeder;

class ToolRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $tools = [
            ['key' => 'seo.run_audit', 'workspace' => 'seo', 'name' => 'اجرای بررسی سئو', 'description' => 'خزش سایت، تحلیل فنی و محتوا و ساخت گزارش', 'permission' => 'seo.audit', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 12],
            ['key' => 'seo.fix_finding', 'workspace' => 'seo', 'name' => 'اصلاح یافته', 'description' => 'اعمال تغییر روی صفحه با تأیید', 'permission' => 'wordpress.update_page', 'risk' => 'medium', 'requires_approval' => true, 'supports_rollback' => true, 'estimated_credits' => 2],
            ['key' => 'seo.discover_keywords', 'workspace' => 'seo', 'name' => 'کشف کلمات کلیدی', 'description' => 'استخراج کلمات از محتوا، Search Console و رقبا', 'permission' => 'seo.keywords', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 3],
            ['key' => 'optimize.technical_check', 'workspace' => 'optimize', 'name' => 'بررسی فنی', 'description' => 'بررسی فنی، سرعت و موبایل', 'permission' => 'optimize.audit', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 10],
            ['key' => 'care.health_check', 'workspace' => 'care', 'name' => 'پایش سلامت', 'description' => 'uptime، SSL، امنیت، بکاپ و عملکرد', 'permission' => 'care.check', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 6],
            ['key' => 'care.action', 'workspace' => 'care', 'name' => 'اقدام پشتیبانی', 'description' => 'اجرای اقدام امن برای رفع رخداد', 'permission' => 'care.action', 'risk' => 'high', 'requires_approval' => true, 'supports_rollback' => true, 'estimated_credits' => 4],
            ['key' => 'content.generate', 'workspace' => 'content', 'name' => 'تولید محتوا', 'description' => 'تولید مقاله با بریف، ساختار سئو و بازبینی', 'permission' => 'content.generate', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 3],
            ['key' => 'content.publish', 'workspace' => 'content', 'name' => 'انتشار محتوا', 'description' => 'انتشار روی سایت با تأیید', 'permission' => 'wordpress.publish', 'risk' => 'high', 'requires_approval' => true, 'supports_rollback' => true, 'estimated_credits' => 2],
            ['key' => 'branding.generate', 'workspace' => 'branding', 'name' => 'تولید هویت برند', 'description' => 'پالت، تایپوگرافی، لحن و راهنما', 'permission' => 'branding.generate', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 5],
            ['key' => 'web.generate', 'workspace' => 'web', 'name' => 'طراحی ساختار سایت', 'description' => 'بریف، نقشه سایت و پیش‌نویس صفحات', 'permission' => 'web.generate', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 6],
            ['key' => 'marketing.campaign', 'workspace' => 'marketing', 'name' => 'طراحی کمپین', 'description' => 'پلن کمپین، کانال‌ها و شاخص‌ها', 'permission' => 'marketing.generate', 'risk' => 'low', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 4],
            ['key' => 'workflow.run', 'workspace' => 'workflow', 'name' => 'اجرای ورک‌فلو', 'description' => 'اجرای مراحل ورک‌فلو با لاگ', 'permission' => 'workflow.run', 'risk' => 'medium', 'requires_approval' => false, 'supports_rollback' => false, 'estimated_credits' => 2],
        ];

        foreach ($tools as $tool) {
            ToolRegistry::updateOrCreate(['key' => $tool['key']], $tool);
        }
    }
}
