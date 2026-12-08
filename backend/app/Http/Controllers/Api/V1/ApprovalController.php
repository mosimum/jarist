<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Services\ApprovalService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $approvals = Approval::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->query('status', 'pending') !== 'all', fn ($q) => $q->where('status', $request->query('status', 'pending')))
            ->when($request->query('workspace'), fn ($q, $w) => $q->where('workspace', $w))
            ->orderByDesc('created_at')
            ->paginate(30);

        return ApiResponse::paginated($approvals, fn (Approval $approval) => $this->serialize($approval));
    }

    public function show(Request $request, Approval $approval)
    {
        $organization = $request->attributes->get('organization');

        if ($approval->organization_id !== $organization->id) {
            return ApiResponse::error('درخواست پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok(array_merge($this->serialize($approval), [
            'description' => $approval->description,
            'reason' => $approval->reason,
            'evidence' => $approval->evidence,
            'permissions' => $approval->permissions,
            'payload' => $approval->payload,
            'review_note' => $approval->review_note,
        ]));
    }

    public function approve(Request $request, Approval $approval)
    {
        $organization = $request->attributes->get('organization');

        if ($approval->organization_id !== $organization->id) {
            return ApiResponse::error('درخواست پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        try {
            $approval = $this->approvals->approve($approval, $request->user(), $data['note'] ?? null);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'approval_failed', 422);
        }

        return ApiResponse::ok($this->serialize($approval));
    }

    public function reject(Request $request, Approval $approval)
    {
        $organization = $request->attributes->get('organization');

        if ($approval->organization_id !== $organization->id) {
            return ApiResponse::error('درخواست پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        $approval = $this->approvals->reject($approval, $request->user(), $data['note'] ?? null);

        return ApiResponse::ok($this->serialize($approval));
    }

    private function serialize(Approval $approval): array
    {
        return [
            'id' => $approval->id,
            'run_id' => $approval->run_id,
            'project_id' => $approval->project_id,
            'workspace' => $approval->workspace,
            'title' => $approval->title,
            'risk' => $approval->risk,
            'credits' => $approval->credits,
            'rollback_available' => $approval->rollback_available,
            'status' => $approval->status,
            'decided_at' => $approval->decided_at,
            'created_at' => $approval->created_at,
        ];
    }
}
