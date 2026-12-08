<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use App\Models\Project;
use App\Services\CreditService;
use App\Modules\Marketing\Services\MarketingService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    public function __construct(
        private readonly MarketingService $marketing,
        private readonly CreditService $credits,
    ) {}

    public function index(Request $request, Project $project)
    {
        $campaigns = Campaign::where('project_id', $project->id)->latest()->paginate(20);

        return ApiResponse::paginated($campaigns);
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate(['prompt' => ['nullable', 'string', 'max:1500']]);

        try {
            $this->credits->charge(
                $request->attributes->get('organization'),
                4,
                'طراحی کمپین مارکتینگ',
                null,
                null,
                $request->user(),
                $project->id,
            );

            $campaign = $this->marketing->generate($project, $data['prompt'] ?? 'کمپین رشد برای '.$project->name);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'generation_failed', 422);
        }

        return ApiResponse::created($campaign->load('assets'));
    }

    public function show(Request $request, Project $project, Campaign $campaign)
    {
        if ($campaign->project_id !== $project->id) {
            return ApiResponse::error('کمپین پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($campaign->load(['assets', 'metrics']));
    }

    public function update(Request $request, Project $project, Campaign $campaign)
    {
        if ($campaign->project_id !== $project->id) {
            return ApiResponse::error('کمپین پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:190'],
            'status' => ['sometimes', 'in:planned,active,paused,completed'],
            'budget_toman' => ['sometimes', 'integer', 'min:0'],
            'plan' => ['sometimes', 'array'],
        ]);

        $campaign->update($data);

        return ApiResponse::ok($campaign->fresh());
    }

    public function storeMetric(Request $request, Project $project, Campaign $campaign)
    {
        if ($campaign->project_id !== $project->id) {
            return ApiResponse::error('کمپین پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'date' => ['required', 'date'],
            'channel' => ['nullable', 'string', 'max:40'],
            'impressions' => ['nullable', 'integer', 'min:0'],
            'clicks' => ['nullable', 'integer', 'min:0'],
            'leads' => ['nullable', 'integer', 'min:0'],
            'conversions' => ['nullable', 'integer', 'min:0'],
            'spend_toman' => ['nullable', 'integer', 'min:0'],
            'revenue_toman' => ['nullable', 'integer', 'min:0'],
        ]);

        $metric = CampaignMetric::updateOrCreate(
            ['campaign_id' => $campaign->id, 'date' => $data['date'], 'channel' => $data['channel'] ?? null],
            $data,
        );

        return ApiResponse::created($metric);
    }

    public function bulkMetrics(Request $request, Project $project, Campaign $campaign)
    {
        if ($campaign->project_id !== $project->id) {
            return ApiResponse::error('کمپین پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'metrics' => ['required', 'array', 'min:1'],
            'metrics.*.date' => ['required', 'date'],
            'metrics.*.channel' => ['nullable', 'string', 'max:40'],
            'metrics.*.impressions' => ['nullable', 'integer', 'min:0'],
            'metrics.*.clicks' => ['nullable', 'integer', 'min:0'],
            'metrics.*.leads' => ['nullable', 'integer', 'min:0'],
            'metrics.*.conversions' => ['nullable', 'integer', 'min:0'],
            'metrics.*.spend_toman' => ['nullable', 'integer', 'min:0'],
            'metrics.*.revenue_toman' => ['nullable', 'integer', 'min:0'],
        ]);

        $count = 0;

        foreach ($data['metrics'] as $row) {
            CampaignMetric::updateOrCreate(
                ['campaign_id' => $campaign->id, 'date' => $row['date'], 'channel' => $row['channel'] ?? null],
                $row,
            );
            $count++;
        }

        return ApiResponse::created(['imported' => $count]);
    }

    public function report(Request $request, Project $project, Campaign $campaign)
    {
        if ($campaign->project_id !== $project->id) {
            return ApiResponse::error('کمپین پیدا نشد.', 'not_found', 404);
        }

        $metrics = $campaign->metrics()->get();
        $totals = [
            'impressions' => (int) $metrics->sum('impressions'),
            'clicks' => (int) $metrics->sum('clicks'),
            'leads' => (int) $metrics->sum('leads'),
            'conversions' => (int) $metrics->sum('conversions'),
            'spend_toman' => (int) $metrics->sum('spend_toman'),
            'revenue_toman' => (int) $metrics->sum('revenue_toman'),
        ];

        $totals['ctr'] = $totals['impressions'] > 0 ? round(($totals['clicks'] / $totals['impressions']) * 100, 2) : 0;
        $totals['roas'] = $totals['spend_toman'] > 0 ? round($totals['revenue_toman'] / $totals['spend_toman'], 2) : null;

        return ApiResponse::ok([
            'campaign' => $campaign->only(['id', 'name', 'status', 'budget_toman', 'starts_on', 'ends_on']),
            'totals' => $totals,
            'by_channel' => $metrics->groupBy('channel')->map(fn ($group, $channel) => [
                'channel' => $channel,
                'impressions' => (int) $group->sum('impressions'),
                'clicks' => (int) $group->sum('clicks'),
                'leads' => (int) $group->sum('leads'),
                'conversions' => (int) $group->sum('conversions'),
                'spend_toman' => (int) $group->sum('spend_toman'),
                'revenue_toman' => (int) $group->sum('revenue_toman'),
            ])->values(),
            'daily' => $metrics->sortBy('date')->values(),
        ]);
    }
}
