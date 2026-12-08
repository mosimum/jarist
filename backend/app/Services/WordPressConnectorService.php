<?php

namespace App\Services;

use App\Models\Site;
use RuntimeException;

class WordPressConnectorService
{
    public function isConnected(Site $site): bool
    {
        return filled($site->connector_key) && filled($site->connector_secret) && filled($site->url);
    }

    /**
     * @param  array<string, string|null>  $fields
     */
    public function updatePage(Site $site, string $url, array $fields): array
    {
        return $this->signedPost($site, '/wp-json/jarist/v1/update', [
            'url' => $url,
            'fields' => $fields,
        ]);
    }

    /**
     * @return array{ok: bool, products: list<array<string, mixed>>, count: int}
     */
    public function products(Site $site): array
    {
        $result = $this->signedPost($site, '/wp-json/jarist/v1/products', ['limit' => 200]);

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'products' => $result['products'] ?? [],
            'count' => (int) ($result['count'] ?? 0),
        ];
    }

    public function indexNowKey(Site $site): string
    {
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->accept('text/plain')
            ->get($site->baseUrl().'/wp-json/jarist/v1/indexnow-key');

        if (! $response->successful()) {
            throw new RuntimeException('دریافت کلید IndexNow از سایت ناموفق بود.');
        }

        $key = trim($response->body());

        if (strlen($key) < 8) {
            throw new RuntimeException('کلید IndexNow معتبر نیست.');
        }

        return $key;
    }

    public function backup(Site $site): array
    {
        return $this->signedPost($site, '/wp-json/jarist/v1/backup', ['type' => 'database']);
    }

    public function updates(Site $site): array
    {
        return $this->signedPost($site, '/wp-json/jarist/v1/updates', ['scope' => 'all']);
    }

    public function createPage(Site $site, array $page): array
    {
        return $this->signedPost($site, '/wp-json/jarist/v1/page', $page);
    }

    private function signedPost(Site $site, string $path, array $payload): array
    {
        if (! $this->isConnected($site)) {
            throw new RuntimeException('اتصال وردپرس برقرار نیست. ابتدا از تنظیمات سایت، افزونهٔ جاریست را متصل کنید.');
        }

        $endpoint = $site->baseUrl().$path;
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', $body, (string) $site->connector_secret);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'X-Jarist-Signature: '.$signature,
            ],
        ]);

        $responseBody = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            throw new RuntimeException('ارتباط با وردپرس برقرار نشد: '.$error);
        }

        $decoded = json_decode((string) $responseBody, true);

        if ($status >= 400) {
            $reason = is_array($decoded) ? ($decoded['error'] ?? $decoded['message'] ?? null) : null;
            throw new RuntimeException('وردپرس درخواست را نپذیرفت (کد '.$status.($reason ? ': '.$reason : '').').');
        }

        return is_array($decoded) ? $decoded : ['ok' => true, 'raw' => $responseBody];
    }

    public function ping(Site $site): array
    {
        $response = \Illuminate\Support\Facades\Http::timeout(10)->get($site->baseUrl().'/wp-json/jarist/v1/ping');

        return [
            'connected' => $response->successful(),
            'payload' => $response->json(),
        ];
    }
}
