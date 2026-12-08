<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentRun;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class RunController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $runs = AgentRun::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->query('workspace'), fn ($q, $w) => $q->where('workspace', $w))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return ApiResponse::paginated($runs, fn (AgentRun $run) => $this->serialize($run));
    }

    public function show(Request $request, AgentRun $run)
    {
        $organization = $request->attributes->get('organization');

        if ($run->organization_id !== $organization->id) {
            return ApiResponse::error('اجرا پیدا نشد.', 'not_found', 404);
        }

        $run->load(['steps', 'artifacts', 'approvals', 'toolCalls', 'thread', 'project']);

        return ApiResponse::ok(array_merge($this->serialize($run), [
            'input' => $run->input,
            'output' => $run->output,
            'error' => $run->error,
            'thread_id' => $run->thread_id,
            'project' => $run->project?->only(['id', 'name']),
            'steps' => $run->steps->map(fn ($step) => [
                'id' => $step->id,
                'title' => $step->title,
                'detail' => $step->detail,
                'status' => $step->status,
                'duration_ms' => $step->duration_ms,
                'cost' => $step->cost_credits,
            ]),
            'artifacts' => $run->artifacts->map(fn ($artifact) => [
                'id' => $artifact->id,
                'type' => $artifact->type,
                'title' => $artifact->title,
                'content' => $artifact->content,
                'created_at' => $artifact->created_at,
            ]),
            'approvals' => $run->approvals->map(fn ($approval) => [
                'id' => $approval->id,
                'title' => $approval->title,
                'status' => $approval->status,
                'risk' => $approval->risk,
                'credits' => $approval->credits,
            ]),
            'tool_calls' => $run->toolCalls->map(fn ($call) => [
                'id' => $call->id,
                'tool' => $call->tool_key,
                'status' => $call->status,
                'duration_ms' => $call->duration_ms,
            ]),
        ]));
    }

    public function cancel(Request $request, AgentRun $run)
    {
        $organization = $request->attributes->get('organization');

        if ($run->organization_id !== $organization->id) {
            return ApiResponse::error('اجرا پیدا نشد.', 'not_found', 404);
        }

        if ($run->isFinished()) {
            return ApiResponse::error('این اجرا قبلاً تمام شده است.', 'already_finished', 422);
        }

        $run->update(['status' => 'cancelled', 'finished_at' => now()]);

        return ApiResponse::ok($this->serialize($run->fresh()));
    }

    private function serialize(AgentRun $run): array
    {
        return [
            'id' => $run->id,
            'title' => $run->title,
            'workspace' => $run->workspace,
            'status' => $run->status,
            'progress' => $run->progress,
            'credits' => $run->cost_credits,
            'estimated_credits' => $run->estimated_credits,
            'created_at' => $run->created_at,
            'finished_at' => $run->finished_at,
        ];
    }
}
