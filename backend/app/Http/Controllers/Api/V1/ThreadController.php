<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Workspace;
use App\Http\Controllers\Controller;
use App\Models\AgentThread;
use App\Models\Project;
use App\Services\AgentRunService;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThreadController extends Controller
{
    public function __construct(
        private readonly AgentRunService $agent,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $threads = AgentThread::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->query('workspace'), fn ($q, $w) => $q->where('workspace', $w))
            ->when(! $request->boolean('archived'), fn ($q) => $q->where('archived', false))
            ->withCount('messages')
            ->orderByDesc('pinned')
            ->orderByDesc('last_message_at')
            ->paginate(min((int) $request->query('per_page', 30), 100));

        return ApiResponse::paginated($threads, fn (AgentThread $thread) => $this->serialize($thread));
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'workspace' => ['required', Rule::enum(Workspace::class)],
            'project_id' => ['nullable', 'string', 'exists:projects,id'],
            'title' => ['nullable', 'string', 'max:160'],
            'mode' => ['nullable', Rule::in(['ask', 'agent', 'plan'])],
        ]);

        $workspace = Workspace::from($data['workspace']);

        if ($data['project_id'] ?? null) {
            $project = Project::where('organization_id', $organization->id)->find($data['project_id']);
            if (! $project) {
                return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
            }
            if ($workspace->requiresSite() && $project->sites()->count() === 0) {
                return ApiResponse::error('برای این ابزار ابتدا سایت پروژه را متصل کنید.', 'site_required', 422);
            }
        } elseif ($workspace->requiresProject()) {
            return ApiResponse::error('این ابزار به یک پروژه نیاز دارد.', 'project_required', 422);
        }

        $thread = AgentThread::create([
            'organization_id' => $organization->id,
            'project_id' => $data['project_id'] ?? null,
            'user_id' => $request->user()->id,
            'workspace' => $workspace->value,
            'mode' => $data['mode'] ?? 'agent',
            'title' => $data['title'] ?? $workspace->label(),
        ]);

        $this->audit->record($request->user(), 'thread.created', [
            'organization_id' => $organization->id,
            'project_id' => $thread->project_id,
            'subject_type' => 'agent_thread',
            'subject_id' => $thread->id,
        ]);

        return ApiResponse::created($this->serialize($thread));
    }

    public function show(Request $request, AgentThread $thread)
    {
        $organization = $request->attributes->get('organization');

        if ($thread->organization_id !== $organization->id) {
            return ApiResponse::error('گفت‌وگو پیدا نشد.', 'not_found', 404);
        }

        $thread->load(['messages', 'runs.steps', 'runs.artifacts', 'project']);

        return ApiResponse::ok(array_merge($this->serialize($thread), [
            'messages' => $thread->messages->map(fn ($message) => [
                'id' => $message->id,
                'role' => $message->role,
                'content' => $message->content,
                'status' => $message->status,
                'run_id' => $message->run_id,
                'created_at' => $message->created_at,
            ]),
            'runs' => $thread->runs->sortByDesc('created_at')->values()->map(fn ($run) => [
                'id' => $run->id,
                'title' => $run->title,
                'workspace' => $run->workspace,
                'status' => $run->status,
                'progress' => $run->progress,
                'credits' => $run->cost_credits,
                'error' => $run->error,
                'created_at' => $run->created_at,
                'steps' => $run->steps->map(fn ($step) => [
                    'id' => $step->id,
                    'title' => $step->title,
                    'detail' => $step->detail,
                    'status' => $step->status,
                ]),
                'artifacts' => $run->artifacts->map(fn ($artifact) => [
                    'id' => $artifact->id,
                    'type' => $artifact->type,
                    'title' => $artifact->title,
                ]),
            ]),
            'project' => $thread->project?->only(['id', 'name']),
        ]));
    }

    public function update(Request $request, AgentThread $thread)
    {
        $organization = $request->attributes->get('organization');

        if ($thread->organization_id !== $organization->id) {
            return ApiResponse::error('گفت‌وگو پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:160'],
            'pinned' => ['sometimes', 'boolean'],
            'archived' => ['sometimes', 'boolean'],
            'mode' => ['sometimes', Rule::in(['ask', 'agent', 'plan'])],
        ]);

        $thread->update($data);

        return ApiResponse::ok($this->serialize($thread));
    }

    public function destroy(Request $request, AgentThread $thread)
    {
        $organization = $request->attributes->get('organization');

        if ($thread->organization_id !== $organization->id) {
            return ApiResponse::error('گفت‌وگو پیدا نشد.', 'not_found', 404);
        }

        $thread->delete();

        return ApiResponse::ok(['deleted' => true]);
    }

    public function sendMessage(Request $request, AgentThread $thread)
    {
        $organization = $request->attributes->get('organization');

        if ($thread->organization_id !== $organization->id) {
            return ApiResponse::error('گفت‌وگو پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'content' => ['required', 'string', 'max:4000'],
            'mode' => ['nullable', Rule::in(['ask', 'agent', 'plan'])],
        ]);

        $workspace = Workspace::tryFrom($thread->workspace) ?? Workspace::General;
        $project = $thread->project_id ? Project::find($thread->project_id) : null;

        try {
            $run = $this->agent->start(
                $organization,
                $project,
                $request->user(),
                $workspace,
                $data['content'],
                $thread,
                $data['mode'] ?? $thread->mode,
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'run_failed', 422);
        }

        return ApiResponse::created([
            'run_id' => $run->id,
            'status' => $run->status,
            'progress' => $run->progress,
        ]);
    }

    private function serialize(AgentThread $thread): array
    {
        return [
            'id' => $thread->id,
            'project_id' => $thread->project_id,
            'workspace' => $thread->workspace,
            'mode' => $thread->mode,
            'title' => $thread->title,
            'pinned' => $thread->pinned,
            'archived' => $thread->archived,
            'messages_count' => $thread->messages_count ?? null,
            'last_message_at' => $thread->last_message_at,
            'created_at' => $thread->created_at,
            'updated_at' => $thread->updated_at,
        ];
    }
}
