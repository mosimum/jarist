<?php

namespace App\Services;

use App\Models\Competitor;
use App\Models\Keyword;
use App\Models\Project;
use Illuminate\Support\Str;

class CompetitorService
{
    public function __construct(
        private readonly CrawlerService $crawler,
        private readonly \App\Support\SafeHttpClient $http,
    ) {}

    public function add(Project $project, string $domain): Competitor
    {
        $domain = preg_replace('#^https?://#i', '', trim($domain)) ?? $domain;
        $domain = rtrim(explode('/', $domain)[0], '/');

        if (! str_contains($domain, '.')) {
            throw new \RuntimeException('دامنهٔ رقیب معتبر نیست.');
        }

        $competitor = Competitor::firstOrCreate(
            ['project_id' => $project->id, 'domain' => $domain],
            ['organization_id' => $project->organization_id, 'name' => $domain],
        );

        $this->analyze($project, $competitor);

        return $competitor->fresh();
    }

    public function analyze(Project $project, Competitor $competitor): Competitor
    {
        $baseUrl = 'https://'.$competitor->domain;

        try {
            $response = $this->http->get($baseUrl, 800_000, 15, 3);
        } catch (\Throwable $e) {
            $competitor->update(['meta' => array_merge($competitor->meta ?? [], ['error' => $e->getMessage()])]);
            return $competitor;
        }

        $titles = [];
        if (preg_match_all('/<title[^>]*>(.*?)<\/title>/is', $response['body'], $m)) {
            $titles = $m[1];
        }
        if (preg_match_all('/<h[12][^>]*>(.*?)<\/h[12]>/is', $response['body'], $m)) {
            $titles = array_merge($titles, $m[1]);
        }

        $ownKeywords = Keyword::where('project_id', $project->id)->pluck('keyword')->map(fn ($k) => Str::lower($k))->all();
        $shared = 0;
        $found = [];

        foreach ($titles as $title) {
            $clean = trim(html_entity_decode(strip_tags($title)));
            $clean = trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);

            if (mb_strlen($clean) < 5) {
                continue;
            }

            $found[] = mb_substr($clean, 0, 120);

            foreach ($ownKeywords as $own) {
                if ($own !== '' && Str::contains(Str::lower($clean), $own)) {
                    $shared++;
                    break;
                }
            }
        }

        $competitor->update([
            'name' => $competitor->name ?: $competitor->domain,
            'shared_keywords' => $shared,
            'authority' => min(100, 20 + (int) round(strlen($response['body']) / 20000)),
            'meta' => array_merge($competitor->meta ?? [], [
                'last_analyzed_at' => now()->toIso8601String(),
                'title_samples' => array_slice(array_values(array_unique($found)), 0, 10),
                'status_code' => $response['status'],
            ]),
        ]);

        return $competitor->fresh();
    }
}
