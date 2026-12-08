<?php

namespace App\Filament\Pages;

use App\Services\SettingsService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class IntegrationSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';

    protected static ?string $navigationLabel = 'تنظیمات اتصال‌ها';

    protected static ?string $title = 'تنظیمات درگاه پرداخت و پیامک';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.integration-settings';

    public ?string $zarinpal_merchant_id = null;

    public bool $zarinpal_sandbox = true;

    public string $sms_driver = 'log';

    public ?string $sms_faraz_api_key = null;

    public ?string $sms_faraz_line_number = null;

    public ?string $sms_faraz_otp_pattern = null;

    public ?string $google_pagespeed_api_key = null;

    public ?string $google_client_id = null;

    public ?string $google_client_secret = null;

    public function mount(): void
    {
        $settings = app(SettingsService::class);

        $this->zarinpal_merchant_id = $settings->get('zarinpal.merchant_id') ?: config('jarist.zarinpal.merchant_id');
        $this->zarinpal_sandbox = $settings->bool('zarinpal.sandbox', (bool) config('jarist.zarinpal.sandbox', true));
        $this->sms_driver = (string) ($settings->get('sms.driver') ?: config('jarist.sms.driver', 'log'));

        $apiKey = $settings->get('sms.faraz.api_key');
        $this->sms_faraz_api_key = $apiKey ? '••••••••' : null;
        $this->sms_faraz_line_number = $settings->get('sms.faraz.line_number') ?: config('jarist.sms.faraz.line_number');
        $this->sms_faraz_otp_pattern = $settings->get('sms.faraz.otp_pattern') ?: config('jarist.sms.faraz.otp_pattern');

        $this->google_pagespeed_api_key = $settings->get('google.pagespeed_api_key') ? '••••••••' : null;
        $this->google_client_id = $settings->get('google.client_id') ?: config('services.google.client_id');
        $this->google_client_secret = $settings->get('google.client_secret') ? '••••••••' : null;
    }

    public function save(SettingsService $settings): void
    {
        if ($this->zarinpal_merchant_id !== null) {
            $settings->set('zarinpal.merchant_id', $this->zarinpal_merchant_id, true);
        }

        $settings->set('zarinpal.sandbox', $this->zarinpal_sandbox ? '1' : '0');
        $settings->set('sms.driver', $this->sms_driver);

        if ($this->sms_faraz_api_key && $this->sms_faraz_api_key !== '••••••••') {
            $settings->set('sms.faraz.api_key', $this->sms_faraz_api_key, true);
            $this->sms_faraz_api_key = '••••••••';
        }

        if ($this->sms_faraz_line_number !== null) {
            $settings->set('sms.faraz.line_number', $this->sms_faraz_line_number);
        }

        if ($this->sms_faraz_otp_pattern !== null) {
            $settings->set('sms.faraz.otp_pattern', $this->sms_faraz_otp_pattern);
        }

        if ($this->google_pagespeed_api_key && $this->google_pagespeed_api_key !== '••••••••') {
            $settings->set('google.pagespeed_api_key', $this->google_pagespeed_api_key, true);
            $this->google_pagespeed_api_key = '••••••••';
        }

        if ($this->google_client_id !== null) {
            $settings->set('google.client_id', $this->google_client_id);
        }

        if ($this->google_client_secret && $this->google_client_secret !== '••••••••') {
            $settings->set('google.client_secret', $this->google_client_secret, true);
            $this->google_client_secret = '••••••••';
        }

        Notification::make()->title('تنظیمات ذخیره شد.')->success()->send();
    }
}
