<?php

namespace Database\Seeders;

use App\Models\WorkflowTemplate;
use Illuminate\Database\Seeder;

class WorkflowTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'key' => 'content_weekly',
                'name' => 'محتوای هفتگی',
                'category' => 'content',
                'description' => 'هر هفته یک مقاله تولید و برای بازبینی آماده می‌کند.',
                'definition' => [
                    'trigger' => ['type' => 'schedule', 'cron' => '0 9 * * 1'],
                    'steps' => [
                        ['type' => 'generate_content', 'name' => 'تولید مقالهٔ هفته', 'prompt' => 'مقالهٔ هفتگی دربارهٔ موضوعات کلیدی پروژه'],
                        ['type' => 'notification', 'name' => 'اطلاع‌رسانی به تیم', 'message' => 'مقالهٔ هفته آماده بازبینی است.'],
                    ],
                ],
            ],
            [
                'key' => 'seo_monthly',
                'name' => 'بررسی ماهانهٔ سئو',
                'category' => 'seo',
                'description' => 'ابتدا هر ماه سایت را بررسی و گزارش آماده می‌کند.',
                'definition' => [
                    'trigger' => ['type' => 'schedule', 'cron' => '0 8 1 * *'],
                    'steps' => [
                        ['type' => 'run_seo_audit', 'name' => 'بررسی سئوی ماهانه'],
                        ['type' => 'notification', 'name' => 'ارسال گزارش', 'message' => 'گزارش سئوی ماهانه آماده است.'],
                    ],
                ],
            ],
            [
                'key' => 'care_backup_watch',
                'name' => 'پایش بکاپ و سلامت',
                'category' => 'care',
                'description' => 'وضعیت بکاپ و سلامت سایت را بررسی و در صورت مشکل اطلاع می‌دهد.',
                'definition' => [
                    'trigger' => ['type' => 'schedule', 'cron' => '0 */6 * * *'],
                    'steps' => [
                        ['type' => 'run_health_check', 'name' => 'بررسی سلامت'],
                        ['type' => 'notification', 'name' => 'اطلاع‌رسانی وضعیت'],
                    ],
                ],
            ],
            [
                'key' => 'support_ticket_first_reply',
                'name' => 'پاسخ اولیهٔ تیکت',
                'category' => 'care',
                'description' => 'به تیکت جدید پاسخ اولیه می‌دهد و به تیم اطلاع می‌دهد.',
                'definition' => [
                    'trigger' => ['type' => 'event', 'event' => 'ticket.created'],
                    'steps' => [
                        ['type' => 'notification', 'name' => 'اطلاع به پشتیبانی', 'message' => 'تیکت جدید ثبت شد.'],
                    ],
                ],
            ],
            [
                'key' => 'weekly_report',
                'name' => 'گزارش هفتگی',
                'category' => 'reporting',
                'description' => 'خلاصهٔ عملکرد هفته را برای مالک حساب ارسال می‌کند.',
                'definition' => [
                    'trigger' => ['type' => 'schedule', 'cron' => '0 18 * * 4'],
                    'steps' => [
                        ['type' => 'notification', 'name' => 'ارسال خلاصهٔ هفتگی', 'message' => 'خلاصهٔ عملکرد هفته آماده است.'],
                    ],
                ],
            ],
        ];

        foreach ($templates as $template) {
            WorkflowTemplate::updateOrCreate(['key' => $template['key']], $template + ['is_active' => true]);
        }
    }
}
