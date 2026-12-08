<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FarazSmsGateway implements SmsGateway
{
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'faraz';
    }

    public function send(string $phone, string $message): array
    {
        return $this->request('/ws/v1/sms/simple', [
            'text' => $message,
            'recipients' => [$this->normalize($phone)],
            'line_number' => $this->config['line_number'],
        ]);
    }

    public function sendPattern(string $phone, string $patternCode, array $values): array
    {
        // Faraz/IranPayamak pattern endpoint. Fallback to plain send if no pattern configured.
        if (! $patternCode) {
            return ['ok' => false, 'id' => null, 'error' => 'pattern_not_configured'];
        }

        return $this->request('/ws/v1/sms/pattern', [
            'pattern_code' => $patternCode,
            'recipient' => $this->normalize($phone),
            'values' => $values,
        ]);
    }

    private function request(string $path, array $payload): array
    {
        $apiKey = $this->config['api_key'] ?? null;

        if (! $apiKey) {
            Log::warning('Faraz SMS api key is not configured.');

            return ['ok' => false, 'id' => null, 'error' => 'sms_not_configured'];
        }

        try {
            $response = Http::withHeaders([
                'Api-Key' => $apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->timeout(10)->post(rtrim($this->config['base_url'], '/').$path, $payload);

            if (! $response->successful()) {
                Log::warning('Faraz SMS request failed.', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return ['ok' => false, 'id' => null, 'error' => 'provider_error'];
            }

            $body = $response->json() ?? [];

            return [
                'ok' => (bool) ($body['success'] ?? $body['status'] ?? true),
                'id' => isset($body['data']['message_id']) ? (string) $body['data']['message_id'] : null,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Faraz SMS exception.', ['message' => $e->getMessage()]);

            return ['ok' => false, 'id' => null, 'error' => 'provider_unreachable'];
        }
    }

    private function normalize(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '98')) {
            $phone = '0'.substr($phone, 2);
        }

        return $phone;
    }
}
