<?php

namespace App\Support;

use RuntimeException;

class SafeHttpClient
{
    /**
     * Fetch a URL with SSRF protection, DNS pinning, size and redirect limits.
     *
     * @return array{status: int, headers: array<string, string>, body: string, url: string, latency_ms: int, redirects: int}
     */
    public function get(string $url, int $maxBytes = 2_000_000, int $timeout = 15, int $maxRedirects = 5): array
    {
        $current = $url;
        $redirects = 0;
        $started = microtime(true);

        while (true) {
            $resolved = SsrfGuard::resolve($current);

            [$status, $headers, $body, $location] = $this->singleRequest($resolved, $maxBytes, $timeout);

            if (in_array($status, [301, 302, 303, 307, 308], true) && $location && $redirects < $maxRedirects) {
                $current = $this->absoluteUrl($current, $location);
                $redirects++;
                continue;
            }

            return [
                'status' => $status,
                'headers' => $headers,
                'body' => $body,
                'url' => $current,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'redirects' => $redirects,
            ];
        }
    }

    /**
     * @param  array{url: string, host: string, port: int, ips: list<string>}  $resolved
     * @return array{0: int, 1: array<string, string>, 2: string, 3: ?string}
     */
    private function singleRequest(array $resolved, int $maxBytes, int $timeout): array
    {
        if (! function_exists('curl_init')) {
            throw new RuntimeException('cURL در دسترس نیست.');
        }

        $headers = [];
        $body = '';
        $location = null;
        $status = 0;

        $ch = curl_init($resolved['url']);
        $pin = $resolved['host'].':'.$resolved['port'].':'.$resolved['ips'][0];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'JaristBot/1.0 (+https://jarist.ir)',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
            CURLOPT_RESOLVE => [$pin],
            CURLOPT_MAXFILESIZE => $maxBytes,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$headers, &$location, &$status) {
                $trimmed = trim($line);

                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $trimmed, $m)) {
                    $status = (int) $m[1];
                    $headers = [];
                } elseif (str_contains($trimmed, ':')) {
                    [$key, $value] = explode(':', $trimmed, 2);
                    $key = strtolower(trim($key));
                    $headers[$key] = trim($value);

                    if ($key === 'location') {
                        $location = trim($value);
                    }
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, $maxBytes) {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    return 0;
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($ok === false && $body === '') {
            throw new RuntimeException('اتصال به سایت برقرار نشد.');
        }

        return [$status, $headers, $body, $location];
    }

    private function absoluteUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($base);
        $root = ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '/')) {
            return $root.$location;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');

        return $root.$dir.'/'.$location;
    }
}
