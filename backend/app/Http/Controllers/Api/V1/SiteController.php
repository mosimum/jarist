<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Site;
use App\Services\AuditLogService;
use App\Modules\Care\Services\SiteHealthService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly SiteHealthService $health,
    ) {}

    public function index(Project $project)
    {
        return ApiResponse::ok($project->sites()->orderByDesc('created_at')->get()->map(fn (Site $site) => $this->serialize($site)));
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'url' => ['required', 'url', 'max:2048'],
            'platform' => ['nullable', 'in:wordpress,woocommerce,shopify,custom,other'],
        ]);

        $site = $project->sites()->create([
            'organization_id' => $project->organization_id,
            'name' => $data['name'],
            'url' => rtrim($data['url'], '/'),
            'platform' => $data['platform'] ?? 'wordpress',
            'status' => 'pending',
            'connector_key' => (string) Str::ulid(),
            'connector_secret' => Str::random(48),
        ]);

        $this->audit->record($request->user(), 'site.created', [
            'project_id' => $project->id,
            'subject_type' => 'site',
            'subject_id' => $site->id,
            'after' => ['url' => $site->url],
        ]);

        return ApiResponse::created($this->serialize($site));
    }

    public function show(Project $project, Site $site)
    {
        abort_unless($site->project_id === $project->id, 404);
        return ApiResponse::ok($this->serialize($site));
    }

    public function update(Request $request, Project $project, Site $site)
    {
        abort_unless($site->project_id === $project->id, 404);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:160'],
            'url' => ['sometimes', 'url', 'max:2048'],
            'platform' => ['sometimes', 'in:wordpress,woocommerce,shopify,custom,other'],
        ]);

        $site->update($data);

        return ApiResponse::ok($this->serialize($site->fresh()));
    }

    public function destroy(Request $request, Project $project, Site $site)
    {
        abort_unless($site->project_id === $project->id, 404);
        $site->delete();

        $this->audit->record($request->user(), 'site.deleted', [
            'project_id' => $project->id,
            'subject_type' => 'site',
            'subject_id' => $site->id,
        ]);

        return ApiResponse::ok(['deleted' => true]);
    }

    public function verify(Request $request, Project $project, Site $site)
    {
        abort_unless($site->project_id === $project->id, 404);
        $result = $this->health->probe($site);

        $site->update([
            'status' => $result['reachable'] ? 'connected' : 'disconnected',
            'health_score' => $result['score'],
            'last_checked_at' => now(),
            'connected_at' => $result['reachable'] ? ($site->connected_at ?? now()) : $site->connected_at,
            'meta' => array_merge($site->meta ?? [], [
                'last_probe' => [
                    'status_code' => $result['status_code'],
                    'latency_ms' => $result['latency_ms'],
                    'ssl' => $result['ssl'],
                    'https_redirect' => $result['https_redirect'],
                ],
            ]),
        ]);

        $this->audit->record($request->user(), 'site.verified', [
            'project_id' => $project->id,
            'subject_type' => 'site',
            'subject_id' => $site->id,
            'meta' => $result,
        ]);

        return ApiResponse::ok([
            'site' => $this->serialize($site->fresh()),
            'probe' => $result,
        ]);
    }

    public function connector(Project $project, Site $site)
    {
        abort_unless($site->project_id === $project->id, 404);
        $site->refresh();
        $secret = $site->connector_secret;

        $site->update(['connector_secret' => Str::random(48)]);

        return ApiResponse::ok([
            'connector_key' => $site->connector_key,
            'connector_secret' => $secret,
            'instructions' => 'Ø§ÛŒÙ† Ú©Ù„ÛŒØ¯ Ø±Ø§ Ø¯Ø± Ø§ÙØ²ÙˆÙ†Ù‡Ù” Ø¬Ø§Ø±ÛŒØ³Øª Ø±ÙˆÛŒ Ø³Ø§ÛŒØª ÙˆØ§Ø±Ø¯ Ú©Ù†ÛŒØ¯. Ú©Ù„ÛŒØ¯ Ù‚Ø¨Ù„ÛŒ Ø¯ÛŒÚ¯Ø± Ù…Ø¹ØªØ¨Ø± Ù†ÛŒØ³Øª.',
        ]);
    }

    private function serialize(Site $site): array
    {
        return [
            'id' => $site->id,
            'project_id' => $site->project_id,
            'name' => $site->name,
            'url' => $site->url,
            'platform' => $site->platform,
            'status' => $site->status,
            'health_score' => $site->health_score,
            'meta' => $site->meta,
            'last_checked_at' => $site->last_checked_at,
            'connected_at' => $site->connected_at,
            'created_at' => $site->created_at,
        ];
    }
}

