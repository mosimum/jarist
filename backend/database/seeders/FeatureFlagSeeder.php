<?php

namespace Database\Seeders;

use App\Models\FeatureFlag;
use Illuminate\Database\Seeder;

class FeatureFlagSeeder extends Seeder
{
    public function run(): void
    {
        $flags = [
            ['key' => 'tool.seo', 'name' => 'ابزار سئو', 'enabled' => true],
            ['key' => 'tool.optimize', 'name' => 'ابزار بهینه‌سازی', 'enabled' => true],
            ['key' => 'tool.care', 'name' => 'ابزار پشتیبانی', 'enabled' => true],
            ['key' => 'tool.content', 'name' => 'ابزار محتوا', 'enabled' => true],
            ['key' => 'tool.branding', 'name' => 'ابزار برندینگ', 'enabled' => true],
            ['key' => 'tool.web', 'name' => 'ابزار طراحی سایت', 'enabled' => true],
            ['key' => 'tool.marketing', 'name' => 'ابزار مارکتینگ', 'enabled' => true],
            ['key' => 'tool.workflow', 'name' => 'ابزار ورک‌فلو', 'enabled' => true],
            ['key' => 'payment.zarinpal', 'name' => 'پرداخت زرین‌پال', 'enabled' => true],
            ['key' => 'payment.card_to_card', 'name' => 'کارت‌به‌کارت', 'enabled' => true],
            ['key' => 'sms.otp', 'name' => 'ورود با پیامک', 'enabled' => true],
            ['key' => 'registration.enabled', 'name' => 'ثبت‌نام', 'enabled' => true],
        ];

        foreach ($flags as $flag) {
            FeatureFlag::updateOrCreate(['key' => $flag['key']], $flag);
        }
    }
}
