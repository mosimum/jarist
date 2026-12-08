<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\WebPage;
use App\Models\WebProject;
use App\Services\CreditService;
use App\Modules\WebDesign\Services\WebDesignService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class WebController extends Controller
{
    public function __construct(
        private readonly WebDesignService $web,
        private readonly CreditService $credits,
    ) {}

    public function index(Request $request, Project $project)
    {
        $projects = WebProject::where('project_id', $project->id)->withCount('pages')->latest()->get();

        return ApiResponse::ok($projects);
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate(['prompt' => ['nullable', 'string', 'max:1500']]);

        try {
            $this->credits->charge(
                $request->attributes->get('organization'),
                6,
                'طراحی سایت',
                null,
                null,
                $request->user(),
                $project->id,
            );

            $webProject = $this->web->generate($project, $data['prompt'] ?? 'طراحی سایت '.$project->name);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'generation_failed', 422);
        }

        return ApiResponse::created($webProject->load('pages'));
    }

    public function show(Request $request, Project $project, WebProject $webProject)
    {
        if ($webProject->project_id !== $project->id) {
            return ApiResponse::error('پروژه طراحی پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($webProject->load('pages'));
    }

    public function publish(Request $request, Project $project, WebProject $webProject)
    {
        if ($webProject->project_id !== $project->id) {
            return ApiResponse::error('پروژه طراحی پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'status' => ['nullable', 'in:draft,publish'],
        ]);

        $approval = \App\Models\Approval::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'requested_by' => $request->user()->id,
            'workspace' => 'web',
            'title' => 'انتشار سایت: '.$webProject->name,
            'description' => 'انتشار صفحات روی وردپرس',
            'reason' => 'انتشار با تأیید شما و با امکان بازگشت انجام می‌شود.',
            'risk' => 'medium',
            'credits' => 3,
            'permissions' => ['wordpress.create_page'],
            'rollback_available' => true,
            'status' => 'pending',
            'payload' => [
                'action' => 'web_publish',
                'web_project_id' => $webProject->id,
                'status' => $data['status'] ?? 'draft',
            ],
            'expires_at' => now()->addDays(7),
        ]);

        return ApiResponse::created(['approval_id' => $approval->id]);
    }

    public function updatePage(Request $request, Project $project, WebProject $webProject, WebPage $page)
    {
        if ($webProject->project_id !== $project->id || $page->web_project_id !== $webProject->id) {
            return ApiResponse::error('صفحه پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:190'],
            'content' => ['sometimes', 'string'],
            'blocks' => ['sometimes', 'array'],
            'status' => ['sometimes', 'in:draft,review,approved,published'],
            'meta' => ['sometimes', 'array'],
        ]);

        $page->update($data);

        return ApiResponse::ok($page->fresh());
    }
}
