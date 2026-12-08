<?php

namespace App\Modules\Care\Services;

use App\Models\Site;
use App\Support\SafeHttpClient;

class SiteHealthService
{
    public function __construct(private readonly SafeHttpClient $http) {}

    /**
     * @return array{reachable: bool, status_code: int, latency_ms: int, ssl: bool, https_redirect: bool, score: int, error: ?string, headers: array}
     */
    public function probe(Site $site): array
    {
        $url = $site->baseUrl();
        $ssl = str_starts_with(strtolower($url), 'https://');

        try {
            $response = $this->http->get($url, 500_000, 12, 3);

            $securityHeaders = collect(['strict-transport-security', 'content-security-policy', 'x-content-type-options', 'x-frame-options'])
                ->filter(fn ($header) => isset($response['headers'][$header]))
                ->count();

            $reachable = $response['status'] > 0 && $response['status'] < 500;
            $score = 0;
            $score += $reachable ? 35 : 0;
            $score += $ssl ? 20 : 0;
            $score += ($response['status'] >= 200 && $response['status'] < 400) ? 20 : 0;
            $score += $response['latency_ms'] < 1500 ? 15 : ($response['latency_ms'] < 3000 ? 8 : 0);
            $score += min(10, $securityHeaders * 3);

            return [
                'reachable' => $reachable,
                'status_code' => $response['status'],
                'latency_ms' => $response['latency_ms'],
                'ssl' => $ssl,
                'https_redirect' => $ssl || str_starts_with(strtolower($response['url']), 'https://'),
                'score' => min(100, $score),
                'error' => null,
                'headers' => $response['headers'],
            ];
        } catch (\Throwable $e) {
            return [
                'reachable' => false,
                'status_code' => 0,
                'latency_ms' => 0,
                'ssl' => $ssl,
                'https_redirect' => false,
                'score' => 0,
                'error' => $e->getMessage(),
                'headers' => [],
            ];
        }
    }

    public function uptime(Site $site): array
    {
        $probe = $this->probe($site);

        return [
            'status' => $probe['reachable'] ? ($probe['status_code'] < 400 ? 'ok' : 'warning') : 'critical',
            'status_code' => $probe['status_code'],
            'latency_ms' => $probe['latency_ms'],
            'message' => $probe['reachable']
                ? 'سایت در دسترس است (کد '.$probe['status_code'].')'
                : ($probe['error'] ?? 'سایت در دسترس نیست.'),
        ];
    }

    public function ssl(Site $site): array
    {
        $host = parse_url($site->baseUrl(), PHP_URL_HOST);
        $ssl = str_starts_with(strtolower($site->baseUrl()), 'https://');

        if (! $ssl || ! $host) {
            return ['status' => 'critical', 'message' => 'سایت روی HTTPS ارائه نمی‌شود.'];
        }

        try {
            $context = stream_context_create([
                'ssl' => ['capture_peer_cert' => true, 'verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true],
            ]);

            $client = @stream_socket_client('ssl://'.$host.':443', $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);

            if (! $client) {
                return ['status' => 'critical', 'message' => 'اتصال SSL برقرار نشد: '.$errstr];
            }

            $params = stream_context_get_params($client);
            fclose($client);

            $certificate = $params['options']['ssl']['peer_certificate'] ?? null;

            if (! $certificate) {
                return ['status' => 'warning', 'message' => 'گواهی SSL قابل خواندن نبود.'];
            }

            $parsed = openssl_x509_parse($certificate);
            $validTo = $parsed['validTo_time_t'] ?? null;
            $daysLeft = $validTo ? (int) floor(($validTo - time()) / 86400) : null;

            if ($daysLeft === null) {
                return ['status' => 'warning', 'message' => 'تاریخ انقضای گواهی مشخص نیست.'];
            }

            if ($daysLeft < 0) {
                return ['status' => 'critical', 'message' => 'گواهی SSL منقضی شده است.', 'days_left' => $daysLeft];
            }

            if ($daysLeft < 14) {
                return ['status' => 'warning', 'message' => 'گواهی SSL تا '.$daysLeft.' روز دیگر منقضی می‌شود.', 'days_left' => $daysLeft];
            }

            return ['status' => 'ok', 'message' => 'گواهی SSL معتبر است ('.$daysLeft.' روز باقی‌مانده).', 'days_left' => $daysLeft];
        } catch (\Throwable $e) {
            return ['status' => 'warning', 'message' => 'بررسی SSL ناموفق بود: '.$e->getMessage()];
        }
    }
}
