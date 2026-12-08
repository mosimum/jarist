<?php

namespace App\Services;

use App\Models\Site;
use App\Support\SafeHttpClient;

class CrawlerService
{
    public function __construct(
        private readonly SafeHttpClient $http,
        private readonly HtmlAnalyzer $analyzer,
    ) {}

    /**
     * @return array{pages: list<array<string, mixed>>, errors: list<array{url: string, error: string}>, robots: array, sitemap_count: int}
     */
    public function crawl(Site $site, int $maxPages = 20, int $maxDepth = 2): array
    {
        $base = $site->baseUrl();
        $host = parse_url($base, PHP_URL_HOST);

        $robots = $this->robots($base);
        $queue = [[$base, 0]];
        $seen = [$base => true];
        $pages = [];
        $errors = [];

        foreach ($this->sitemapUrls($base, $robots) as $url) {
            if (count($seen) >= $maxPages * 2) {
                break;
            }
            if (! isset($seen[$url])) {
                $seen[$url] = true;
                $queue[] = [$url, 1];
            }
        }

        while ($queue !== [] && count($pages) < $maxPages) {
            [$url, $depth] = array_shift($queue);

            try {
                $response = $this->http->get($url, (int) config('jarist.security.crawler_max_bytes', 2_000_000));
            } catch (\Throwable $e) {
                $errors[] = ['url' => $url, 'error' => $e->getMessage()];
                continue;
            }

            $contentType = $response['headers']['content-type'] ?? 'text/html';

            if (! str_contains($contentType, 'html')) {
                continue;
            }

            $analysis = $this->analyzer->analyze($response['body'], $response['url']);

            $pages[] = array_merge($analysis, [
                'url' => $response['url'],
                'status_code' => $response['status'],
                'latency_ms' => $response['latency_ms'],
            ]);

            if ($depth < $maxDepth) {
                foreach ($this->extractLinks($response['body'], $response['url'], $host) as $link) {
                    if (! isset($seen[$link]) && count($seen) < $maxPages * 4) {
                        $seen[$link] = true;
                        $queue[] = [$link, $depth + 1];
                    }
                }
            }
        }

        return [
            'pages' => $pages,
            'errors' => $errors,
            'robots' => $robots,
            'sitemap_count' => count($seen) - 1,
        ];
    }

    private function robots(string $base): array
    {
        try {
            $response = $this->http->get(rtrim($base, '/').'/robots.txt', 100_000, 8, 2);
        } catch (\Throwable) {
            return ['exists' => false, 'sitemaps' => [], 'disallow' => []];
        }

        if ($response['status'] !== 200) {
            return ['exists' => false, 'sitemaps' => [], 'disallow' => []];
        }

        $sitemaps = [];
        $disallow = [];

        foreach (preg_split('/\r?\n/', $response['body']) as $line) {
            $line = trim($line);
            if (stripos($line, 'sitemap:') === 0) {
                $sitemaps[] = trim(substr($line, 8));
            } elseif (stripos($line, 'disallow:') === 0) {
                $path = trim(substr($line, 9));
                if ($path !== '') {
                    $disallow[] = $path;
                }
            }
        }

        return ['exists' => true, 'sitemaps' => $sitemaps, 'disallow' => $disallow];
    }

    /**
     * @return list<string>
     */
    private function sitemapUrls(string $base, array $robots): array
    {
        $candidates = array_merge($robots['sitemaps'] ?? [], [
            rtrim($base, '/').'/sitemap.xml',
            rtrim($base, '/').'/sitemap_index.xml',
            rtrim($base, '/').'/wp-sitemap.xml',
        ]);

        $urls = [];

        foreach (array_unique($candidates) as $sitemap) {
            if (count($urls) >= 500) {
                break;
            }

            try {
                $response = $this->http->get($sitemap, 1_000_000, 12, 2);
            } catch (\Throwable) {
                continue;
            }

            if ($response['status'] !== 200) {
                continue;
            }

            if (! preg_match_all('#<loc>\s*(.*?)\s*</loc>#i', $response['body'], $matches)) {
                continue;
            }

            foreach ($matches[1] as $loc) {
                $loc = html_entity_decode(trim($loc));
                if (str_starts_with($loc, 'http') && $this->isCrawlableUrl($loc)) {
                    $urls[] = $loc;
                }
            }

            if ($urls !== []) {
                break;
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return list<string>
     */
    private function extractLinks(string $html, string $baseUrl, ?string $host): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $links = [];

        foreach ($xpath->query('//a[@href]') as $anchor) {
            $href = trim($anchor->getAttribute('href'));

            if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                continue;
            }

            $absolute = $this->absolute($baseUrl, $href);
            $targetHost = parse_url($absolute, PHP_URL_HOST);

            if (! $targetHost || $targetHost !== $host) {
                continue;
            }

            $absolute = strtok($absolute, '#');

            if (! $this->isCrawlableUrl($absolute)) {
                continue;
            }

            $links[$absolute] = $absolute;
        }

        return array_values($links);
    }

    private function isCrawlableUrl(string $url): bool
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        $query = strtolower((string) parse_url($url, PHP_URL_QUERY));

        $blockedPathParts = ['wp-admin', 'wp-login', 'wp-json', 'xmlrpc', 'wp-cron', 'wp-content', 'wp-includes', 'feed', 'embed', '/cart', '/checkout', '/my-account', 'lost-password'];
        foreach ($blockedPathParts as $part) {
            if (str_contains($path, $part)) {
                return false;
            }
        }

        $blockedQueryParts = ['replytocom', 'preview', 'customize', 'rest_route', 'add-to-cart', 'wc-ajax'];
        foreach ($blockedQueryParts as $part) {
            if ($query !== '' && str_contains($query, $part)) {
                return false;
            }
        }

        if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|css|js|pdf|zip|rar|mp4|mp3|woff2?)$/i', $path)) {
            return false;
        }

        return true;
    }

    private function absolute(string $base, string $href): string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $parts = parse_url($base);
        $root = ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($href, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $root.$href;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');

        return $root.$dir.'/'.$href;
    }
}
