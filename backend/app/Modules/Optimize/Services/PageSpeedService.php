<?php

namespace App\Modules\Optimize\Services;

use App\Services\SettingsService;

use App\Models\CoreWebVital;
use App\Models\Site;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class PageSpeedService
{
    public function __construct(private readonly SettingsService $settings) {}

    public function apiKey(): ?string
    {
        return $this->settings->get('google.pagespeed_api_key') ?: config('jarist.pagespeed.key');
    }

    public function isConfigured(): bool
    {
        return filled($this->apiKey());
    }

    public function lighthouseAvailable(): bool
    {
        return file_exists($this->lighthouseScript()) && file_exists($this->chromePath());
    }

    /**
     * @return array{score: int, lcp: ?float, cls: ?float, inp: ?float, fcp: ?float, ttfb: ?float, metrics: array, source: string}
     */
    public function measure(Site $site, ?string $url = null, string $strategy = 'mobile'): array
    {
        $target = $url ?: $site->baseUrl();
        $source = 'lighthouse';
        $errors = [];

        if ($this->isConfigured()) {
            try {
                $metrics = $this->runApi($target, $strategy);
                $source = 'pagespeed';

                return $this->store($site, $target, $strategy, $metrics, $source);
            } catch (\Throwable $e) {
                $errors[] = 'PageSpeed: '.$e->getMessage();
            }
        }

        try {
            $metrics = $this->runLighthouse($target, $strategy);

            return $this->store($site, $target, $strategy, $metrics, $source);
        } catch (\Throwable $e) {
            $errors[] = 'Lighthouse: '.$e->getMessage();
        }

        throw new RuntimeException('اندازه‌گیری CWV ناموفق بود. '.implode(' | ', $errors));
    }

    private function runApi(string $target, string $strategy): array
    {
        $response = Http::timeout(90)->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed', [
            'url' => $target,
            'strategy' => $strategy,
            'key' => $this->apiKey(),
            'category' => ['performance', 'seo', 'accessibility', 'best-practices'],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('HTTP '.$response->status());
        }

        $body = $response->json();
        $lighthouse = $body['lighthouseResult'] ?? [];
        $audits = $lighthouse['audits'] ?? [];

        return [
            'score' => (int) round(((float) ($lighthouse['categories']['performance']['score'] ?? 0)) * 100),
            'lcp' => $this->metric($audits, 'largest-contentful-paint'),
            'cls' => $this->metric($audits, 'cumulative-layout-shift', 4),
            'inp' => $this->metric($audits, 'total-blocking-time'),
            'fcp' => $this->metric($audits, 'first-contentful-paint'),
            'ttfb' => $this->metric($audits, 'server-response-time'),
            'categories' => [
                'seo' => (int) round(((float) ($lighthouse['categories']['seo']['score'] ?? 0)) * 100),
                'accessibility' => (int) round(((float) ($lighthouse['categories']['accessibility']['score'] ?? 0)) * 100),
                'best_practices' => (int) round(((float) ($lighthouse['categories']['best-practices']['score'] ?? 0)) * 100),
            ],
            'crux' => $body['loadingExperience']['metrics'] ?? [],
            'fetch_time' => $lighthouse['fetchTime'] ?? null,
        ];
    }

    private function runLighthouse(string $target, string $strategy): array
    {
        if (! $this->lighthouseAvailable()) {
            throw new RuntimeException('نه کلید PageSpeed تنظیم شده و نه Lighthouse لوکال در دسترس است.');
        }

        $command = escapeshellarg($this->nodePath())
            .' '.escapeshellarg($this->lighthouseScript())
            .' '.escapeshellarg($target)
            .' '.escapeshellarg($strategy);

        $environment = array_filter([
            'SystemRoot' => getenv('SystemRoot') ?: 'C:\\WINDOWS',
            'WINDIR' => getenv('WINDIR') ?: 'C:\\WINDOWS',
            'PATH' => getenv('PATH') ?: 'C:\\Program Files\\nodejs',
            'TEMP' => getenv('TEMP') ?: sys_get_temp_dir(),
            'TMP' => getenv('TMP') ?: sys_get_temp_dir(),
            'USERPROFILE' => getenv('USERPROFILE') ?: null,
            'CHROME_PATH' => $this->chromePath(),
        ]);

        $result = Process::timeout(240)->env($environment)->run($command);

        if (! $result->successful()) {
            throw new RuntimeException(mb_substr(trim($result->errorOutput() ?: $result->output()), 0, 300));
        }

        $payload = json_decode($result->output(), true);
        $lhr = $payload['lhr'] ?? null;

        if (! is_array($lhr)) {
            throw new RuntimeException('خروجی Lighthouse نامعتبر است.');
        }

        $audits = $lhr['audits'] ?? [];

        return [
            'score' => (int) round(((float) ($lhr['categories']['performance']['score'] ?? 0)) * 100),
            'lcp' => $this->metric($audits, 'largest-contentful-paint'),
            'cls' => $this->metric($audits, 'cumulative-layout-shift', 4),
            'inp' => $this->metric($audits, 'total-blocking-time'),
            'fcp' => $this->metric($audits, 'first-contentful-paint'),
            'ttfb' => $this->metric($audits, 'server-response-time'),
            'categories' => [
                'seo' => (int) round(((float) ($lhr['categories']['seo']['score'] ?? 0)) * 100),
                'accessibility' => (int) round(((float) ($lhr['categories']['accessibility']['score'] ?? 0)) * 100),
                'best_practices' => (int) round(((float) ($lhr['categories']['best-practices']['score'] ?? 0)) * 100),
            ],
            'crux' => [],
            'fetch_time' => $lhr['fetchTime'] ?? null,
        ];
    }

    private function store(Site $site, string $target, string $strategy, array $metrics, string $source): array
    {
        CoreWebVital::create([
            'site_id' => $site->id,
            'url' => mb_substr($target, 0, 2048),
            'strategy' => $strategy,
            'lcp' => $metrics['lcp'],
            'cls' => $metrics['cls'],
            'inp' => $metrics['inp'],
            'fcp' => $metrics['fcp'],
            'ttfb' => $metrics['ttfb'],
            'performance_score' => $metrics['score'],
            'raw' => [
                'source' => $source,
                'categories' => $metrics['categories'],
                'crux' => $metrics['crux'],
                'fetch_time' => $metrics['fetch_time'],
            ],
            'measured_at' => now(),
        ]);

        return [
            'score' => $metrics['score'],
            'lcp' => $metrics['lcp'],
            'cls' => $metrics['cls'],
            'inp' => $metrics['inp'],
            'fcp' => $metrics['fcp'],
            'ttfb' => $metrics['ttfb'],
            'metrics' => array_merge($metrics['categories'], ['crux' => $metrics['crux']]),
            'source' => $source,
        ];
    }

    private function metric(array $audits, string $key, int $precision = 2): ?float
    {
        return isset($audits[$key]['numericValue']) ? round((float) $audits[$key]['numericValue'], $precision) : null;
    }

    private function lighthouseScript(): string
    {
        return (string) (config('jarist.pagespeed.lighthouse_script') ?: base_path('../tools/lighthouse/run.mjs'));
    }

    private function nodePath(): string
    {
        return (string) (config('jarist.pagespeed.node') ?: 'node');
    }

    private function chromePath(): string
    {
        return (string) (config('jarist.pagespeed.chrome_path') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
    }
}
