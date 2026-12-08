<?php

namespace App\Modules\Seo\Services;

use App\Services\SettingsService;

use App\Models\GscMetric;
use App\Models\GscProperty;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GscService
{
    public function __construct(private readonly SettingsService $settings) {}

    private function clientId(): ?string
    {
        return $this->settings->get('google.client_id') ?: config('services.google.client_id');
    }

    private function clientSecret(): ?string
    {
        return $this->settings->get('google.client_secret') ?: config('services.google.client_secret');
    }

    public function status(Project $project): array
    {
        $properties = GscProperty::where('project_id', $project->id)->get();

        return [
            'connected' => $properties->isNotEmpty(),
            'oauth_configured' => filled($this->clientId()),
            'properties' => $properties->map(fn (GscProperty $p) => [
                'id' => $p->id,
                'property' => $p->property,
                'status' => $p->status,
                'last_synced_at' => $p->last_synced_at,
            ]),
        ];
    }

    public function connect(Project $project, string $property, array $tokens): GscProperty
    {
        return GscProperty::updateOrCreate(
            ['project_id' => $project->id, 'property' => $property],
            [
                'organization_id' => $project->organization_id,
                'access_token' => $tokens['access_token'] ?? null,
                'refresh_token' => $tokens['refresh_token'] ?? null,
                'token_expires_at' => isset($tokens['expires_in']) ? now()->addSeconds((int) $tokens['expires_in']) : null,
                'status' => 'connected',
            ],
        );
    }

    public function sync(GscProperty $property): array
    {
        if (! $property->refresh_token) {
            throw new RuntimeException('اتصال Search Console معتبر نیست. لطفاً دوباره متصل شوید.');
        }

        $clientId = $this->clientId();
        $clientSecret = $this->clientSecret();

        if (! $clientId || ! $clientSecret) {
            throw new RuntimeException('تنظیمات اتصال گوگل کامل نیست.');
        }

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $property->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
            throw new RuntimeException('دریافت دسترسی گوگل ناموفق بود.');
        }

        $accessToken = $tokenResponse->json('access_token');

        $end = now()->subDay()->toDateString();
        $start = now()->subDays(90)->toDateString();

        $response = Http::withToken($accessToken)->post(
            'https://searchconsole.googleapis.com/webmasters/v3/sites/'.rawurlencode($property->property).'/searchAnalytics/query',
            [
                'startDate' => $start,
                'endDate' => $end,
                'dimensions' => ['query', 'page', 'device', 'country'],
                'rowLimit' => 25000,
            ],
        );

        if (! $response->successful()) {
            throw new RuntimeException('دریافت دادهٔ Search Console ناموفق بود.');
        }

        $rows = $response->json('rows') ?? [];
        $count = 0;

        foreach ($rows as $row) {
            [$query, $page, $device, $country] = array_pad($row['keys'] ?? [], 4, null);

            GscMetric::create([
                'property_id' => $property->id,
                'date' => $end,
                'query' => $query ? mb_substr($query, 0, 190) : null,
                'page' => $page ? mb_substr($page, 0, 2048) : null,
                'device' => $device,
                'country' => $country,
                'clicks' => (int) ($row['clicks'] ?? 0),
                'impressions' => (int) ($row['impressions'] ?? 0),
                'ctr' => (float) ($row['ctr'] ?? 0),
                'position' => (float) ($row['position'] ?? 0),
            ]);

            if ($query) {
                $keyword = \App\Models\Keyword::where('project_id', $property->project_id)
                    ->where('keyword', mb_substr($query, 0, 190))
                    ->first();

                if ($keyword) {
                    \App\Models\RankSnapshot::updateOrCreate(
                        ['keyword_id' => $keyword->id, 'date' => $end],
                        [
                            'organization_id' => $property->organization_id,
                            'project_id' => $property->project_id,
                            'position' => (int) round((float) ($row['position'] ?? 0)),
                            'url' => $page ? mb_substr($page, 0, 2048) : null,
                            'impressions' => (int) ($row['impressions'] ?? 0),
                            'clicks' => (int) ($row['clicks'] ?? 0),
                        ],
                    );
                }
            }

            $count++;
        }

        $property->update(['last_synced_at' => now(), 'status' => 'connected']);

        return ['synced' => $count, 'start' => $start, 'end' => $end];
    }
}
