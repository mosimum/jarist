<?php

namespace App\Modules\Seo\Services;

use App\Services\CrawlerService;
use App\Services\NotificationService;

use App\Models\AuditLog;
use App\Models\MonitorEvent;
use App\Models\Project;
use App\Models\SeoAudit;
use App\Models\SeoFinding;
use App\Models\SeoPage;
use App\Models\Site;
use Illuminate\Support\Facades\DB;

class SeoAuditService
{
    public function __construct(
        private readonly CrawlerService $crawler,
        private readonly NotificationService $notifications,
        private readonly \App\Support\SafeHttpClient $http,
    ) {}

    public function run(Project $project, Site $site, ?SeoAudit $audit = null): SeoAudit
    {
        $audit ??= SeoAudit::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'status' => 'running',
            'started_at' => now(),
        ]);

        $audit->update(['status' => 'running', 'started_at' => now()]);

        try {
            $result = $this->crawler->crawl($site, 30, 2);

            DB::transaction(function () use ($audit, $result, $project, $site) {
                SeoPage::where('audit_id', $audit->id)->delete();

                $findings = [];
                $totalScore = 0;

                foreach ($result['pages'] as $page) {
                    $score = 100;
                    $pageFindings = $this->pageFindings($page, $site);

                    foreach ($pageFindings as $finding) {
                        $score -= match ($finding['severity']) {
                            'critical' => 25,
                            'high' => 15,
                            'medium' => 8,
                            default => 3,
                        };
                        $findings[] = $finding;
                    }

                    $score = max(0, $score);
                    $totalScore += $score;

                    $seoPage = SeoPage::create([
                        'audit_id' => $audit->id,
                        'url' => mb_substr($page['url'], 0, 2048),
                        'title' => $page['title'],
                        'meta_description' => $page['meta_description'],
                        'status_code' => $page['status_code'],
                        'score' => $score,
                        'word_count' => $page['word_count'],
                        'h1_count' => $page['headings']['h1'] ?? 0,
                        'images_count' => $page['images_count'],
                        'images_missing_alt' => $page['images_missing_alt'],
                        'internal_links' => $page['internal_links'],
                        'external_links' => $page['external_links'],
                        'headings' => $page['headings'],
                        'schema_types' => $page['schema_types'],
                    ]);

                    foreach ($pageFindings as $finding) {
                        SeoFinding::create(array_merge($finding, [
                            'organization_id' => $project->organization_id,
                            'project_id' => $project->id,
                            'audit_id' => $audit->id,
                            'page_id' => $seoPage->id,
                            'status' => 'open',
                        ]));
                    }
                }

                $duplicateTitles = collect($result['pages'])
                    ->filter(fn ($page) => filled($page['title'] ?? null))
                    ->groupBy(fn ($page) => mb_strtolower(trim((string) $page['title'])))
                    ->filter(fn ($group) => $group->count() > 1);

                foreach ($duplicateTitles as $title => $group) {
                    SeoFinding::create([
                        'organization_id' => $project->organization_id,
                        'project_id' => $project->id,
                        'audit_id' => $audit->id,
                        'category' => 'content',
                        'severity' => 'medium',
                        'title' => 'عنوان تکراری در چند صفحه',
                        'page' => $group->first()['url'],
                        'evidence' => 'عنوان «'.$title.'» در '.$group->count().' صفحه تکرار شده است.',
                        'recommendation' => 'برای هر صفحه عنوان یکتا و توصیفی بنویسید.',
                        'impact' => 3,
                        'effort' => 2,
                        'fix_type' => 'title',
                    ]);
                }

                $duplicateDescriptions = collect($result['pages'])
                    ->filter(fn ($page) => filled($page['meta_description'] ?? null))
                    ->groupBy(fn ($page) => mb_strtolower(trim((string) $page['meta_description'])))
                    ->filter(fn ($group) => $group->count() > 1);

                foreach ($duplicateDescriptions->take(5) as $description => $group) {
                    SeoFinding::create([
                        'organization_id' => $project->organization_id,
                        'project_id' => $project->id,
                        'audit_id' => $audit->id,
                        'category' => 'content',
                        'severity' => 'low',
                        'title' => 'توضیحات متای تکراری',
                        'page' => $group->first()['url'],
                        'evidence' => 'توضیحات یکسان در '.$group->count().' صفحه.',
                        'recommendation' => 'توضیحات متا را برای هر صفحه اختصاصی کنید.',
                        'impact' => 2,
                        'effort' => 2,
                        'fix_type' => 'meta_description',
                    ]);
                }

                $internalLinks = collect($result['pages'])
                    ->flatMap(fn ($page) => $page['internal_link_urls'] ?? [])
                    ->unique()
                    ->reject(fn ($url) => str_contains($url, '#'))
                    ->take(35);

                foreach ($internalLinks as $link) {
                    try {
                        $response = $this->http->get($link, 200_000, 10, 2);
                        if ($response['status'] >= 400) {
                            SeoFinding::create([
                                'organization_id' => $project->organization_id,
                                'project_id' => $project->id,
                                'audit_id' => $audit->id,
                                'category' => 'technical',
                                'severity' => $response['status'] >= 500 ? 'high' : 'medium',
                                'title' => 'لینک داخلی شکسته',
                                'page' => $link,
                                'evidence' => 'کد پاسخ: '.$response['status'],
                                'recommendation' => 'لینک را اصلاح یا به آدرس معتبر هدایت کنید.',
                                'impact' => 3,
                                'effort' => 1,
                            ]);
                        }
                    } catch (\Throwable) {
                        // ignore transient link failures
                    }
                }

                if ($result['pages'] !== [] && ! str_starts_with(strtolower($result['pages'][0]['url']), 'https://')) {
                    SeoFinding::create([
                        'organization_id' => $project->organization_id,
                        'project_id' => $project->id,
                        'audit_id' => $audit->id,
                        'category' => 'technical',
                        'severity' => 'high',
                        'title' => 'سایت روی HTTPS نیست',
                        'page' => $result['pages'][0]['url'],
                        'evidence' => 'آدرس اصلی با http بارگذاری شده است.',
                        'recommendation' => 'کل سایت را به HTTPS منتقل و ریدایرکت کنید.',
                        'impact' => 4,
                        'effort' => 2,
                        'fix_type' => 'https',
                    ]);
                }

                if (! $result['robots']['exists']) {                    SeoFinding::create([
                        'organization_id' => $project->organization_id,
                        'project_id' => $project->id,
                        'audit_id' => $audit->id,
                        'category' => 'technical',
                        'severity' => 'medium',
                        'title' => 'فایل robots.txt وجود ندارد',
                        'page' => $site->baseUrl().'/robots.txt',
                        'evidence' => 'درخواست robots.txt پاسخ معتبر نداشت.',
                        'recommendation' => 'یک robots.txt با نقشهٔ سایت و مسیرهای مجاز اضافه کنید.',
                        'impact' => 2,
                        'effort' => 1,
                        'fix_type' => 'robots',
                    ]);
                }

                if ($result['pages'] === []) {
                    SeoFinding::create([
                        'organization_id' => $project->organization_id,
                        'project_id' => $project->id,
                        'audit_id' => $audit->id,
                        'category' => 'technical',
                        'severity' => 'critical',
                        'title' => 'هیچ صفحه‌ای خزش نشد',
                        'page' => $site->baseUrl(),
                        'evidence' => 'صفحهٔ اصلی پاسخ HTML معتبری برنگرداند.',
                        'recommendation' => 'دسترسی سایت، فایروال یا ریدایرکت‌ها را بررسی کنید.',
                        'impact' => 5,
                        'effort' => 2,
                    ]);
                }

                $score = $result['pages'] === [] ? 0 : (int) round($totalScore / count($result['pages']));

                $audit->update([
                    'status' => 'completed',
                    'score' => $score,
                    'pages_crawled' => count($result['pages']),
                    'issues_found' => count($findings) + ($result['robots']['exists'] ? 0 : 1),
                    'summary' => [
                        'avg_score' => $score,
                        'robots_exists' => $result['robots']['exists'],
                        'errors' => count($result['errors']),
                        'sitemap_urls' => $result['sitemap_count'],
                    ],
                    'finished_at' => now(),
                ]);

                $site->update([
                    'health_score' => $score,
                    'last_checked_at' => now(),
                    'status' => 'connected',
                ]);

                MonitorEvent::create([
                    'organization_id' => $project->organization_id,
                    'project_id' => $project->id,
                    'site_id' => $site->id,
                    'workspace' => 'seo',
                    'type' => 'audit_completed',
                    'severity' => $score < 50 ? 'high' : ($score < 75 ? 'medium' : 'info'),
                    'title' => 'بررسی سئو کامل شد',
                    'detail' => 'امتیاز کلی: '.$score.' از ۱۰۰',
                    'occurred_at' => now(),
                ]);
            });

            $this->notifications->notifyOrganization(
                $project->organization_id,
                'seo',
                'بررسی سئو آماده شد',
                'امتیاز سایت: '.$audit->score.' از ۱۰۰ — '.$audit->pages_crawled.' صفحه بررسی شد.',
                '/app/p/'.$project->id.'/seo/audit',
            );

            return $audit->fresh();
        } catch (\Throwable $e) {
            $audit->update([
                'status' => 'failed',
                'finished_at' => now(),
                'summary' => ['error' => $e->getMessage()],
            ]);

            throw $e;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pageFindings(array $page, Site $site): array
    {
        $findings = [];
        $url = mb_substr($page['url'], 0, 2048);

        $add = function (string $category, string $severity, string $title, string $evidence, string $recommendation, int $impact, int $effort, ?string $fixType = null, ?array $payload = null) use (&$findings, $url) {
            $findings[] = [
                'category' => $category,
                'severity' => $severity,
                'title' => $title,
                'page' => $url,
                'evidence' => $evidence,
                'recommendation' => $recommendation,
                'impact' => $impact,
                'effort' => $effort,
                'fix_type' => $fixType,
                'fix_payload' => $payload,
            ];
        };

        if (($page['status_code'] ?? 0) >= 400) {
            $add('technical', 'critical', 'صفحه با خطای HTTP', 'کد وضعیت: '.$page['status_code'], 'علت خطا یا ریدایرکت را برطرف کنید.', 5, 2);
        }

        if (empty($page['title'])) {
            $add('content', 'high', 'عنوان صفحه خالی است', 'تگ title یافت نشد.', 'برای هر صفحه عنوان یکتا و توصیفی بنویسید.', 5, 1, 'title');
        } elseif ($page['title_length'] < 30) {
            $add('content', 'medium', 'عنوان صفحه کوتاه است', 'طول عنوان: '.$page['title_length'].' کاراکتر', 'عنوان را بین ۳۰ تا ۶۰ کاراکتر کامل کنید.', 3, 1, 'title');
        } elseif ($page['title_length'] > 65) {
            $add('content', 'medium', 'عنوان صفحه بلند است', 'طول عنوان: '.$page['title_length'].' کاراکتر', 'عنوان را کوتاه‌تر کنید تا کامل نمایش داده شود.', 3, 1, 'title');
        }

        if (empty($page['meta_description'])) {
            $add('content', 'high', 'توضیحات متا وجود ندارد', 'تگ meta description یافت نشد.', 'برای هر صفحه توضیح متای ۱۲۰ تا ۱۶۰ کاراکتری بنویسید.', 4, 1, 'meta_description');
        } elseif ($page['meta_description_length'] > 170) {
            $add('content', 'low', 'توضیحات متا بلند است', 'طول: '.$page['meta_description_length'].' کاراکتر', 'توضیح متا را کوتاه‌تر کنید.', 2, 1, 'meta_description');
        }

        $h1 = $page['headings']['h1'] ?? 0;
        if ($h1 === 0) {
            $add('content', 'high', 'تیتر اصلی (H1) وجود ندارد', 'تعداد H1: صفر', 'یک H1 یکتا با کلمهٔ کلیدی اصلی اضافه کنید.', 4, 2, 'h1');
        } elseif ($h1 > 1) {
            $add('content', 'medium', 'چند تیتر H1 وجود دارد', 'تعداد H1: '.$h1, 'فقط یک H1 اصلی نگه دارید و بقیه را به H2 تبدیل کنید.', 3, 1, 'h1');
        }

        if ($page['images_missing_alt'] > 0) {
            $add('content', 'medium', 'تصاویر بدون متن جایگزین', $page['images_missing_alt'].' تصویر از '.$page['images_count'].' تصویر alt ندارد.', 'برای تصاویر معنادار alt توصیفی بنویسید.', 3, 1, 'image_alt');
        }

        if ($page['word_count'] < 300) {
            $add('content', 'medium', 'محتوای صفحه کم است', 'تعداد کلمات: '.$page['word_count'], 'حداقل ۳۰۰ کلمه محتوای ارزشمند اضافه کنید.', 3, 3, 'content');
        }

        if ($page['internal_links'] < 2) {
            $add('technical', 'medium', 'لینک داخلی کافی نیست', 'تعداد لینک داخلی: '.$page['internal_links'], 'به صفحات مرتبط داخلی لینک بدهید.', 3, 2, 'internal_links');
        }

        if (! empty($page['meta_robots']) && str_contains(strtolower((string) $page['meta_robots']), 'noindex')) {
            $path = strtolower((string) parse_url($page['url'], PHP_URL_PATH));
            $expectedNoindex = preg_match('#/(cart|checkout|my-account|lost-password|wp-login)#', $path) === 1;

            if (! $expectedNoindex) {
                $add('index', 'critical', 'صفحه noindex است', 'meta robots: '.$page['meta_robots'], 'اگر این صفحه باید در گوگل نمایش داده شود، noindex را حذف کنید.', 5, 1, 'robots_meta');
            }
        }

        if (empty($page['canonical'])) {
            $add('technical', 'low', 'تگ canonical وجود ندارد', 'لینک canonical یافت نشد.', 'برای جلوگیری از محتوای تکراری canonical اضافه کنید.', 2, 1, 'canonical');
        }

        if (empty($page['viewport'])) {
            $add('technical', 'high', 'تنظیمات موبایل وجود ندارد', 'متا viewport یافت نشد.', 'تگ viewport را اضافه کنید تا سایت روی موبایل درست نمایش داده شود.', 4, 1, 'viewport');
        }

        if (empty($page['lang'])) {
            $add('technical', 'low', 'زبان صفحه مشخص نیست', 'ویژگی lang روی html تنظیم نشده است.', 'ویژگی lang="fa" را اضافه کنید.', 2, 1, 'lang');
        }

        if (empty($page['schema_types'])) {
            $add('technical', 'low', 'داده ساختاریافته ندارد', 'هیچ اسکیمای JSON-LD یافت نشد.', 'برای نوع محتوا (مقاله، محصول، سازمان) schema اضافه کنید.', 2, 2, 'schema');
        }

        if (($page['latency_ms'] ?? 0) > 2500) {
            $add('performance', 'high', 'پاسخ‌دهی صفحه کند است', 'زمان پاسخ: '.$page['latency_ms'].' میلی‌ثانیه', 'کش، تصاویر و اسکریپت‌های سنگین را بهینه کنید.', 4, 3, 'performance');
        }

        if (! str_starts_with(strtolower($page['url']), 'https://')) {
            $add('technical', 'high', 'صفحه روی HTTPS نیست', 'آدرس: '.$page['url'], 'کل سایت را به HTTPS منتقل و ریدایرکت کنید.', 4, 2, 'https');
        }

        return $findings;
    }
}
