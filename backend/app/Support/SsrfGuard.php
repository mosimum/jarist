<?php

namespace App\Support;

use RuntimeException;

class SsrfGuard
{
    /**
     * Validate URL and return pinned IP addresses for safe requests.
     *
     * @return array{url: string, host: string, port: int, ips: list<string>}
     */
    public static function resolve(string $url): array
    {
        $parts = parse_url($url);

        if (! $parts || empty($parts['host'])) {
            throw new RuntimeException('آدرس نامعتبر است.');
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('فقط آدرس‌های http و https مجاز هستند.');
        }

        $host = $parts['host'];
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        $allowPrivate = (bool) config('jarist.security.allow_private_hosts', false);
        $allowedPorts = config('jarist.security.allowed_ports', [80, 443, 8080, 8443]);

        if ($allowPrivate && in_array($host, ['127.0.0.1', 'localhost', '::1'], true) && ! in_array($port, $allowedPorts, true)) {
            $allowedPorts[] = $port;
        }

        if (! in_array($port, $allowedPorts, true)) {
            throw new RuntimeException('پورت مورد نظر مجاز نیست.');
        }

        $ips = self::resolveHost($host);

        if ($ips === []) {
            throw new RuntimeException('آدرس سایت قابل شناسایی نیست.');
        }

        if (! $allowPrivate || ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            foreach ($ips as $ip) {
                if (self::isBlockedIp($ip)) {
                    throw new RuntimeException('آدرس سایت مجاز نیست.');
                }
            }
        }

        return [
            'url' => $url,
            'host' => $host,
            'port' => $port,
            'ips' => $ips,
        ];
    }

    /**
     * @return list<string>
     */
    public static function resolveHost(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $ips = @gethostbynamel($host) ?: [];

        $records = @dns_get_record($host, DNS_AAAA) ?: [];
        foreach ($records as $record) {
            if (! empty($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }

    public static function isBlockedIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }

        $blocked = ['169.254.169.254', '100.100.100.200', '0.0.0.0'];

        return in_array($ip, $blocked, true);
    }
}
