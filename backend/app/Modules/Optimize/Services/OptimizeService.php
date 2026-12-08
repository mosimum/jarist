<?php

namespace App\Modules\Optimize\Services;

use App\Services\CrawlerService;
use App\Services\WordPressConnectorService;

use App\Models\MonitorEvent;
use App\Models\Project;
use App\Models\SeoFinding;
use App\Models\Site;
use App\Models\SiteCheck;

class OptimizeService
{
    public function __construct(
        private readonly CrawlerService $crawler,
        private readonly WordPressConnectorService $wordpress,
    ) {}

    public function runTechnicalCheck(Project $project, Site $site): SiteCheck
    {
        $check = SiteCheck::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'type' => 'technical',
            'status' => 'running',
        ]);

        try {
            $crawl = $this->crawler->crawl($site, 10, 1);
            $issues = [];
            $score = 100;
            $pages = $crawl['pages'];

            foreach ($pages as $page) {
                if (($page['status_code'] ?? 0) >= 400) {
                    $issues[] = ['severity' => 'critical', 'title' => 'خطای HTTP', 'page' => $page['url'], 'detail' => 'کد '.$page['status_code']];
                    $score -= 20;
                }
                if (! empty($page['meta_robots']) && str_contains(strtolower($page['meta_robots']), 'noindex')) {
                    $issues[] = ['severity' => 'high', 'title' => 'صفحه noindex', 'page' => $page['url']];
                    $score -= 10;
                }
                if (($page['latency_ms'] ?? 0) > 2000) {
                    $issues[] = ['severity' => 'high', 'title' => 'پاسخ کند', 'page' => $page['url'], 'detail' => $page['latency_ms'].'ms'];
                    $score -= 8;
                }
                if ($page['images_missing_alt'] > 0) {
                    $issues[] = ['severity' => 'medium', 'title' => 'تصویر بدون alt', 'page' => $page['url'], 'detail' => $page['images_missing_alt'].' تصویر'];
                    $score -= 4;
                }
                if (empty($page['meta_description'])) {
                    $issues[] = ['severity' => 'medium', 'title' => 'بدون توضیحات متا', 'page' => $page['url']];
                    $score -= 4;
                }
                if (empty($page['viewport'])) {
                    $issues[] = ['severity' => 'high', 'title' => 'بدون viewport موبایل', 'page' => $page['url']];
                    $score -= 8;
                }
            }

            if (! $crawl['robots']['exists']) {
                $issues[] = ['severity' => 'medium', 'title' => 'robots.txt ندارد', 'page' => $site->baseUrl().'/robots.txt'];
                $score -= 5;
            }

            $score = max(0, min(100, $score));

            $check->update([
                'status' => 'completed',
                'score' => $score,
                'results' => [
                    'pages' => count($pages),
                    'avg_latency_ms' => $pages === [] ? 0 : (int) round(collect($pages)->avg('latency_ms')),
                    'errors' => $crawl['errors'],
                ],
                'issues' => $issues,
                'checked_at' => now(),
            ]);

            $site->update(['health_score' => $score, 'last_checked_at' => now(), 'status' => 'connected']);

            MonitorEvent::create([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'site_id' => $site->id,
                'workspace' => 'optimize',
                'type' => 'technical_check',
                'severity' => $score < 60 ? 'high' : ($score < 80 ? 'medium' : 'info'),
                'title' => 'بررسی فنی انجام شد',
                'detail' => 'امتیاز '.$score.' — '.count($issues).' مورد',
                'occurred_at' => now(),
            ]);

            return $check->fresh();
        } catch (\Throwable $e) {
            $check->update(['status' => 'failed', 'checked_at' => now(), 'issues' => [['title' => $e->getMessage()]]]);
            throw $e;
        }
    }

    public function reportText(SiteCheck $check): string
    {
        $lines = [
            '# گزارش بهینه‌سازی فنی',
            '',
            'امتیاز: '.$check->score.' از ۱۰۰',
            'صفحات بررسی‌شده: '.($check->results['pages'] ?? 0),
            '',
            '## موارد قابل اصلاح',
        ];

        foreach (array_slice($check->issues ?? [], 0, 20) as $issue) {
            $lines[] = '- ['.($issue['severity'] ?? 'info').'] '.$issue['title'].' — '.($issue['page'] ?? '').' '.($issue['detail'] ?? '');
        }

        return implode("\n", $lines);
    }

    public function scanProducts(Project $project, Site $site): array
    {
        if (! $this->wordpress->isConnected($site)) {
            return [
                'available' => false,
                'message' => 'برای بررسی محصولات، اتصال وردپرس و ووکامرس را از تنظیمات سایت فعال کنید.',
                'products' => [],
            ];
        }

        try {
            $result = $this->wordpress->products($site);
        } catch (\Throwable $e) {
            return [
                'available' => false,
                'message' => $e->getMessage(),
                'products' => [],
            ];
        }

        $stored = [];

        foreach ($result['products'] as $product) {
            $issues = [];

            if (blank($product['meta_title'] ?? null)) {
                $issues[] = 'عنوان سئو ندارد';
            }
            if (blank($product['meta_description'] ?? null)) {
                $issues[] = 'توضیحات متا ندارد';
            }
            if ((int) ($product['description_length'] ?? 0) < 120) {
                $issues[] = 'توضیحات محصول کوتاه است';
            }
            if (($product['image_alt'] ?? '') === '') {
                $issues[] = 'alt تصویر اصلی خالی است';
            }

            $score = max(0, 100 - count($issues) * 20);

            $record = \App\Models\ProductSeo::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'external_id' => (string) $product['id'],
                ],
                [
                    'organization_id' => $project->organization_id,
                    'site_id' => $site->id,
                    'name' => mb_substr((string) $product['name'], 0, 255),
                    'url' => mb_substr((string) $product['url'], 0, 2048),
                    'sku' => $product['sku'] ?: null,
                    'meta_title' => $product['meta_title'] ?: null,
                    'meta_description' => $product['meta_description'] ?: null,
                    'images_count' => (int) ($product['images_count'] ?? 0),
                    'images_missing_alt' => ($product['image_alt'] ?? '') === '' ? 1 : 0,
                    'score' => $score,
                    'issues' => $issues,
                ],
            );

            $stored[] = [
                'id' => $record->id,
                'external_id' => $record->external_id,
                'name' => $record->name,
                'url' => $record->url,
                'score' => $record->score,
                'issues' => $issues,
                'image_url' => $product['image_url'] ?? null,
            ];
        }

        \App\Models\MonitorEvent::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'workspace' => 'optimize',
            'type' => 'product_scan',
            'severity' => collect($stored)->where('score', '<', 60)->count() > 0 ? 'medium' : 'info',
            'title' => 'بررسی محصولات انجام شد',
            'detail' => count($stored).' محصول بررسی شد.',
            'occurred_at' => now(),
        ]);

        return [
            'available' => true,
            'message' => count($stored).' محصول بررسی شد.',
            'products' => $stored,
        ];
    }
}
