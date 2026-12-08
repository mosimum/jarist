<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $projects = Project::query()
            ->where('organization_id', $organization->id)
            ->with(['sites'])
            ->withCount(['threads', 'findings'])
            ->when($request->boolean('archived'), fn ($q) => $q->whereNotNull('archived_at'))
            ->when(! $request->boolean('archived'), fn ($q) => $q->whereNull('archived_at'))
            ->orderByDesc('updated_at')
            ->get();

        return ApiResponse::ok($projects->map(fn (Project $project) => $this->serialize($project)));
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:2000'],
            'industry' => ['nullable', 'string', 'max:80'],
            'audience' => ['nullable', 'string', 'max:200'],
            'goals' => ['nullable', 'array'],
            'goals.*' => ['string', 'max:80'],
            'site_url' => ['nullable', 'url', 'max:2048'],
            'site_name' => ['nullable', 'string', 'max:160'],
            'platform' => ['nullable', 'in:wordpress,woocommerce,shopify,custom,other'],
        ]);

        $project = Project::create([
            'organization_id' => $organization->id,
            'name' => $data['name'],
            'type' => $data['type'] ?? 'business',
            'description' => $data['description'] ?? null,
            'industry' => $data['industry'] ?? null,
            'audience' => $data['audience'] ?? null,
            'goals' => $data['goals'] ?? [],
            'created_by' => $request->user()->id,
            'status' => 'active',
        ]);

        if (! empty($data['site_url'])) {
            $project->sites()->create([
                'organization_id' => $organization->id,
                'name' => $data['site_name'] ?? $project->name,
                'url' => $data['site_url'],
                'platform' => $data['platform'] ?? 'wordpress',
                'status' => 'pending',
            ]);
        }

        $this->audit->record($request->user(), 'project.created', [
            'organization_id' => $organization->id,
            'project_id' => $project->id,
            'subject_type' => 'project',
            'subject_id' => $project->id,
            'after' => ['name' => $project->name],
        ]);

        return ApiResponse::created($this->serialize($project->load('sites')));
    }

    public function show(Request $request, Project $project)
    {
        if ($project->organization_id !== $request->attributes->get('organization_id')) {
            return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
        }

        $project->load(['sites', 'members.user'])->loadCount(['threads', 'findings']);

        return ApiResponse::ok($this->serialize($project));
    }

    public function update(Request $request, Project $project)
    {
        if ($project->organization_id !== $request->attributes->get('organization_id')) {
            return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:160'],
            'type' => ['sometimes', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:2000'],
            'industry' => ['nullable', 'string', 'max:80'],
            'audience' => ['nullable', 'string', 'max:200'],
            'goals' => ['nullable', 'array'],
            'brand' => ['nullable', 'array'],
            'status' => ['sometimes', 'in:active,paused'],
        ]);

        $before = $project->only(array_keys($data));
        $project->update($data);

        $this->audit->record($request->user(), 'project.updated', [
            'project_id' => $project->id,
            'subject_type' => 'project',
            'subject_id' => $project->id,
            'before' => $before,
            'after' => $data,
        ]);

        return ApiResponse::ok($this->serialize($project->fresh()->load('sites')));
    }

    public function destroy(Request $request, Project $project)
    {
        if ($project->organization_id !== $request->attributes->get('organization_id')) {
            return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
        }

        $project->update(['status' => 'archived', 'archived_at' => now()]);

        $this->audit->record($request->user(), 'project.archived', [
            'project_id' => $project->id,
            'subject_type' => 'project',
            'subject_id' => $project->id,
        ]);

        return ApiResponse::ok(['archived' => true]);
    }

    private function serialize(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'slug' => $project->slug,
            'type' => $project->type,
            'description' => $project->description,
            'industry' => $project->industry,
            'audience' => $project->audience,
            'goals' => $project->goals ?? [],
            'brand' => $project->brand ?? [],
            'status' => $project->status,
            'archived_at' => $project->archived_at,
            'threads_count' => $project->threads_count ?? null,
            'findings_count' => $project->findings_count ?? null,
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
            'sites' => $project->sites->map(fn ($site) => [
                'id' => $site->id,
                'name' => $site->name,
                'url' => $site->url,
                'platform' => $site->platform,
                'status' => $site->status,
                'health_score' => $site->health_score,
                'last_checked_at' => $site->last_checked_at,
            ])->values(),
        ];
    }
}
