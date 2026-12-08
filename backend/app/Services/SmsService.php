<?php

namespace App\Services;

use App\Models\SmsLog;
use App\Services\Sms\FarazSmsGateway;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsGateway;

class SmsService
{
    private ?SmsGateway $gateway = null;

    public function __construct(private readonly SettingsService $settings) {}

    public function driver(): string
    {
        return (string) ($this->settings->get('sms.driver') ?: config('jarist.sms.driver', 'log'));
    }

    private function farazConfig(): array
    {
        return [
            'api_key' => $this->settings->get('sms.faraz.api_key') ?: config('jarist.sms.faraz.api_key'),
            'line_number' => $this->settings->get('sms.faraz.line_number') ?: config('jarist.sms.faraz.line_number'),
            'otp_pattern' => $this->settings->get('sms.faraz.otp_pattern') ?: config('jarist.sms.faraz.otp_pattern'),
            'base_url' => $this->settings->get('sms.faraz.base_url') ?: config('jarist.sms.faraz.base_url'),
        ];
    }

    public function gateway(): SmsGateway
    {
        if ($this->gateway) {
            return $this->gateway;
        }

        $this->gateway = $this->driver() === 'faraz'
            ? new FarazSmsGateway($this->farazConfig())
            : new LogSmsGateway();

        return $this->gateway;
    }

    public function isConfigured(): bool
    {
        if ($this->driver() === 'log') {
            return true;
        }

        $config = $this->farazConfig();

        return filled($config['api_key']) && filled($config['line_number']);
    }

    public function send(string $phone, string $message, ?string $template = null, ?string $organizationId = null): bool
    {
        $log = SmsLog::create([
            'organization_id' => $organizationId,
            'phone' => $phone,
            'template' => $template,
            'message' => $message,
            'provider' => $this->gateway()->name(),
            'status' => 'pending',
        ]);

        $result = $this->gateway()->send($phone, $message);

        $log->update([
            'status' => $result['ok'] ? 'sent' : 'failed',
            'provider_message_id' => $result['id'],
            'error' => $result['error'],
        ]);

        return $result['ok'];
    }

    public function sendOtp(string $phone, string $code): bool
    {
        $pattern = $this->farazConfig()['otp_pattern'];

        $log = SmsLog::create([
            'phone' => $phone,
            'template' => 'otp',
            'message' => 'کد ورود جاریست',
            'provider' => $this->gateway()->name(),
            'status' => 'pending',
        ]);

        $result = $pattern
            ? $this->gateway()->sendPattern($phone, $pattern, [$code])
            : $this->gateway()->send($phone, "کد ورود شما به جاریست: {$code}");

        $log->update([
            'status' => $result['ok'] ? 'sent' : 'failed',
            'provider_message_id' => $result['id'],
            'error' => $result['error'],
        ]);

        return $result['ok'];
    }

    public function sendAlert(string $phone, string $message): bool
    {
        return $this->send($phone, $message, 'alert');
    }
}
