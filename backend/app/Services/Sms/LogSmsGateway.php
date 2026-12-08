<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $phone, string $message): array
    {
        Log::info('[SMS:log] outgoing message', [
            'phone' => $this->mask($phone),
            'message' => $this->maskCode($message),
        ]);

        return ['ok' => true, 'id' => 'log-'.now()->timestamp, 'error' => null];
    }

    public function sendPattern(string $phone, string $patternCode, array $values): array
    {
        return $this->send($phone, 'pattern:'.$patternCode.' '.implode(' ', $values));
    }

    private function mask(string $phone): string
    {
        return strlen($phone) > 4 ? substr($phone, 0, 4).'***'.substr($phone, -2) : $phone;
    }

    private function maskCode(string $message): string
    {
        return preg_replace('/\b\d{4,6}\b/', '******', $message) ?? $message;
    }
}
