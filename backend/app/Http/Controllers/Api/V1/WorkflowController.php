<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Project;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowVersion;
use App\Services\CreditService;
use App\Modules\Workflow\Services\WorkflowService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkflowController extends Controller
{
    public function __construct(
        private readonly WorkflowService $workflows,
        private readonly CreditService $credits,
    ) {}

    public function templates()
    {
        return ApiResponse::ok($this->workflows->templates());
    }

    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $workflows = Workflow::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->withCount('runs')
            ->latest()
            ->paginate(30);

        return ApiResponse::paginated($workflows);
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'project_id' => ['nullable', 'string', 'exists:projects,id'],
            'template_key' => ['nullable', 'string', 'exists:workflow_templates,key'],
            'definition' => ['nullable', 'array'],
            'definition.trigger' => ['nullable', 'array'],
            'definition.steps' => ['nullable', 'array'],
        ]);

        $project = null;
        if ($data['project_id'] ?? null) {
            $project = Project::where('organization_id', $organization->id)->find($data['project_id']);
            if (! $project) {
                return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
            }
        }

        $template = isset($data['template_key'])
            ? WorkflowTemplate::where('key', $data['template_key'])->first()
            : null;

        $definition = $data['definition'] ?? $template?->definition ?? [
            'trigger' => ['type' => 'manual'],
            'steps' => [['type' => 'notification', 'name' => 'اطلاع‌رسانی']],
        ];

        $workflow = Workflow::create([
            'organization_id' => $organization->id,
            'project_id' => $project?->id,
            'template_id' => $template?->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'scope' => $project ? 'project' : 'account',
            'status' => 'draft',
            'trigger_type' => $definition['trigger']['type'] ?? 'manual',
            'trigger_config' => $definition['trigger'] ?? [],
            'current_version' => 0,
        ]);

        $this->workflows->saveVersion($workflow, $definition, $request->user()->id);

        return ApiResponse::created($workflow->fresh()->load('latestVersion'));
    }

    public function show(Request $request, Workflow $workflow)
    {
        if ($workflow->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('ورک‌فلو پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($workflow->load(['latestVersion', 'versions', 'project:id,name']));
    }

    public function update(Request $request, Workflow $workflow)
    {
        if ($workflow->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('ورک‌فلو پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'paused', 'archived'])],
            'definition' => ['sometimes', 'array'],
            'definition.trigger' => ['nullable', 'array'],
            'definition.steps' => ['required_with:definition', 'array'],
        ]);

        if (isset($data['definition'])) {
            $this->workflows->saveVersion($workflow, $data['definition'], $request->user()->id);
        }

        $workflow->update(collect($data)->except('definition')->all());

        return ApiResponse::ok($workflow->fresh()->load('latestVersion'));
    }

    public function activate(Request $request, Workflow $workflow)
    {
        if ($workflow->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('ورک‌فلو پیدا نشد.', 'not_found', 404);
        }

        $approval = Approval::create([
            'organization_id' => $workflow->organization_id,
            'project_id' => $workflow->project_id,
            'requested_by' => $request->user()->id,
            'workspace' => 'workflow',
            'title' => 'فعال‌سازی: '.$workflow->name,
            'description' => 'فعال‌سازی ورک‌فلو برای اجرای خودکار',
            'reason' => 'فعال‌سازی فقط با تأیید شما انجام می‌شود.',
            'risk' => 'medium',
            'credits' => 0,
            'permissions' => ['workflow.activate'],
            'rollback_available' => true,
            'status' => 'pending',
            'payload' => ['action' => 'workflow_activate', 'workflow_id' => $workflow->id],
        ]);

        return ApiResponse::created(['approval_id' => $approval->id]);
    }

    public function run(Request $request, Workflow $workflow)
    {
        if ($workflow->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('ورک‌فلو پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate(['dry_run' => ['nullable', 'boolean']]);

        try {
            if (! ($data['dry_run'] ?? false)) {
                $this->credits->charge($request->attributes->get('organization'), 2, 'اجرای ورک‌فلو', null, null, $request->user(), $workflow->project_id);
            }

            $run = $this->workflows->run($workflow, 'manual', (bool) ($data['dry_run'] ?? false));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'run_failed', 422);
        }

        return ApiResponse::created($run);
    }

    public function runs(Request $request, Workflow $workflow)
    {
        if ($workflow->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('ورک‌فلو پیدا نشد.', 'not_found', 404);
        }

        $runs = WorkflowRun::where('workflow_id', $workflow->id)->with('steps')->latest()->paginate(20);

        return ApiResponse::paginated($runs);
    }

    public function runShow(Request $request, Workflow $workflow, WorkflowRun $run)
    {
        if ($workflow->organization_id !== $request->attributes->get('organization')->id || $run->workflow_id !== $workflow->id) {
            return ApiResponse::error('اجرا پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($run->load('steps'));
    }
}
