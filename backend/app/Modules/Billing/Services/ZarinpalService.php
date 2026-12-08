<?php

namespace App\Modules\Billing\Services;

use App\Services\SettingsService;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ZarinpalService
{
    public function __construct(private readonly SettingsService $settings) {}

    private function merchantId(): ?string
    {
        return $this->settings->get('zarinpal.merchant_id') ?: config('jarist.zarinpal.merchant_id');
    }

    public function isConfigured(): bool
    {
        return filled($this->merchantId());
    }

    public function sandbox(): bool
    {
        return $this->settings->bool('zarinpal.sandbox', (bool) config('jarist.zarinpal.sandbox', true));
    }

    private function requestUrl(): string
    {
        return $this->sandbox() ? config('jarist.zarinpal.sandbox_request_url') : config('jarist.zarinpal.request_url');
    }

    private function verifyUrl(): string
    {
        return $this->sandbox() ? config('jarist.zarinpal.sandbox_verify_url') : config('jarist.zarinpal.verify_url');
    }

    private function startUrl(): string
    {
        return $this->sandbox() ? config('jarist.zarinpal.sandbox_start_url') : config('jarist.zarinpal.start_url');
    }

    /**
     * @return array{authority: string, payment_url: string, raw: array}
     */
    public function request(int $amountToman, string $description, string $callbackUrl, ?string $mobile = null, ?string $email = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('درگاه پرداخت پیکربندی نشده است.');
        }

        $payload = [
            'merchant_id' => $this->merchantId(),
            'amount' => max(1000, $amountToman * 10),
            'currency' => 'IRR',
            'description' => $description,
            'callback_url' => $callbackUrl,
        ];

        if ($mobile) {
            $payload['metadata']['mobile'] = $mobile;
        }
        if ($email) {
            $payload['metadata']['email'] = $email;
        }

        $response = Http::acceptJson()->timeout(20)->post($this->requestUrl(), $payload);

        if (! $response->successful()) {
            Log::warning('Zarinpal request failed', ['status' => $response->status()]);
            throw new RuntimeException('درگاه پرداخت در دسترس نیست. لطفاً بعداً تلاش کنید.');
        }

        $body = $response->json() ?? [];
        $code = (int) ($body['data']['code'] ?? 0);

        if ($code !== 100 || empty($body['data']['authority'])) {
            Log::warning('Zarinpal rejected request', ['code' => $code]);
            throw new RuntimeException('ایجاد تراکنش ناموفق بود. لطفاً دوباره تلاش کنید.');
        }

        return [
            'authority' => (string) $body['data']['authority'],
            'payment_url' => $this->startUrl().$body['data']['authority'],
            'raw' => $body,
        ];
    }

    /**
     * @return array{success: bool, code: int, ref_id: ?string, card_pan: ?string, fee: int, raw: array}
     */
    public function verify(string $authority, int $amountToman): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('درگاه پرداخت پیکربندی نشده است.');
        }

        $response = Http::acceptJson()->timeout(20)->post($this->verifyUrl(), [
            'merchant_id' => $this->merchantId(),
            'amount' => max(1000, $amountToman * 10),
            'authority' => $authority,
        ]);

        $body = $response->json() ?? [];
        $code = (int) ($body['data']['code'] ?? 0);

        return [
            'success' => in_array($code, [100, 101], true),
            'code' => $code,
            'ref_id' => isset($body['data']['ref_id']) ? (string) $body['data']['ref_id'] : null,
            'card_pan' => $body['data']['card_pan'] ?? null,
            'fee' => (int) ($body['data']['fee'] ?? 0),
            'raw' => $body,
        ];
    }
}
