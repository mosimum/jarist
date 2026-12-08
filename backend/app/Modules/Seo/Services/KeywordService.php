<?php

namespace App\Modules\Seo\Services;

use App\Services\CrawlerService;

use App\Models\GscMetric;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\Site;
use Illuminate\Support\Str;

class KeywordService
{
    public function __construct(private readonly CrawlerService $crawler) {}

    /**
     * Discover keywords from real site content, GSC data and competitors.
     *
     * @return array{created: int, total: int}
     */
    public function discover(Project $project, Site $site, int $limit = 40): array
    {
        $candidates = [];

        $crawl = $this->crawler->crawl($site, 25, 1);

        foreach ($crawl['pages'] as $page) {
            $title = trim((string) ($page['title'] ?? ''));
            if ($title !== '') {
                $this->pushCandidate($candidates, $title, 'crawl', $site->url);
            }

            foreach (array_keys($page['headings'] ?? []) as $tag) {
                // headings counts are numeric; phrases come from title/meta only
            }

            $description = trim((string) ($page['meta_description'] ?? ''));
            if ($description !== '') {
                $short = Str::limit($description, 60, '');
                $this->pushCandidate($candidates, $short, 'crawl', $page['url']);
            }
        }

        $gsc = GscMetric::query()
            ->whereHas('property', fn ($q) => $q->where('project_id', $project->id))
            ->selectRaw('query, sum(impressions) as impressions, avg(position) as position, sum(clicks) as clicks')
            ->whereNotNull('query')
            ->groupBy('query')
            ->orderByDesc('impressions')
            ->limit(20)
            ->get();

        foreach ($gsc as $row) {
            $candidates[] = [
                'keyword' => $row->query,
                'source' => 'gsc',
                'impressions' => (int) $row->impressions,
                'clicks' => (int) $row->clicks,
                'position' => (int) round((float) $row->position),
            ];
        }

        $created = 0;

        foreach (array_slice($candidates, 0, $limit * 3) as $candidate) {
            $keyword = trim(mb_substr($candidate['keyword'], 0, 190));

            if (mb_strlen($keyword) < 3) {
                continue;
            }

            $impressions = (int) ($candidate['impressions'] ?? 0);
            $position = $candidate['position'] ?? null;

            $opportunity = $this->opportunity($impressions, $position);

            $record = Keyword::firstOrCreate(
                ['project_id' => $project->id, 'keyword' => $keyword],
                [
                    'organization_id' => $project->organization_id,
                    'intent' => $this->guessIntent($keyword),
                    'volume' => $impressions > 0 ? $impressions : 0,
                    'difficulty' => $position ? min(90, max(5, (int) $position * 3)) : 50,
                    'opportunity' => $opportunity,
                    'source' => $candidate['source'],
                    'position' => $position,
                    'status' => 'new',
                    'meta' => ['discovered_at' => now()->toIso8601String(), 'reference' => $candidate['reference'] ?? null],
                ],
            );

            if ($record->wasRecentlyCreated) {
                $created++;
            }
        }

        return ['created' => $created, 'total' => Keyword::where('project_id', $project->id)->count()];
    }

    private function pushCandidate(array &$candidates, string $text, string $source, string $reference): void
    {
        $clean = trim(preg_replace('/[|—–\-–]\s*.*$/u', '', $text) ?? $text);
        $clean = trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);

        if (mb_strlen($clean) >= 4 && mb_strlen($clean) <= 70) {
            $candidates[] = ['keyword' => $clean, 'source' => $source, 'reference' => $reference];
        }

        $words = preg_split('/\s+/u', $clean) ?: [];
        if (count($words) > 5) {
            $candidates[] = ['keyword' => implode(' ', array_slice($words, 0, 4)), 'source' => $source, 'reference' => $reference];
        }
    }

    private function opportunity(int $impressions, ?int $position): int
    {
        $base = $position === null ? 45 : max(10, 100 - ($position * 5));
        $demand = $impressions > 0 ? min(40, (int) round(log10($impressions + 1) * 10)) : 0;

        return min(100, $base + $demand);
    }

    private function guessIntent(string $keyword): string
    {
        if (preg_match('/خرید|قیمت|ارزان|فروش|سفارش|تخفیف/u', $keyword)) {
            return 'transactional';
        }
        if (preg_match('/بهترین|مقایسه|بررسی|انتخاب|چرا/u', $keyword)) {
            return 'commercial';
        }
        if (preg_match('/چیست|چگونه|راهنما|آموزش|معنی/u', $keyword)) {
            return 'informational';
        }

        return 'informational';
    }
}
