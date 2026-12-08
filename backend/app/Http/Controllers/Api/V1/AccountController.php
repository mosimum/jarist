<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentRun;
use App\Models\Approval;
use App\Models\ContentItem;
use App\Models\Invoice;
use App\Models\Project;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function export(Request $request)
    {
        $user = $request->user();
        $organizations = $user->organizations()->pluck('organizations.id');
        $projects = Project::whereIn('organization_id', $organizations)->with('sites')->limit(500)->get();

        return ApiResponse::ok([
            'user' => $user->only(['id', 'name', 'phone', 'email', 'locale', 'created_at']),
            'organizations' => $user->organizations()->get()->map(fn ($org) => $org->only(['id', 'name', 'slug', 'credit_balance', 'created_at'])),
            'projects' => $projects->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'type' => $project->type,
                'industry' => $project->industry,
                'created_at' => $project->created_at,
                'sites' => $project->sites->map(fn ($site) => $site->only(['id', 'name', 'url', 'status'])),
            ]),
            'invoices' => Invoice::whereIn('organization_id', $organizations)->limit(1000)->get()->map(fn (Invoice $invoice) => $invoice->only(['id', 'number', 'title', 'total_toman', 'status', 'created_at', 'paid_at'])),
            'runs' => AgentRun::whereIn('organization_id', $organizations)->limit(1000)->get()->map(fn (AgentRun $run) => $run->only(['id', 'title', 'workspace', 'status', 'cost_credits', 'created_at'])),
            'approvals' => Approval::whereIn('organization_id', $organizations)->limit(1000)->get()->map(fn (Approval $approval) => $approval->only(['id', 'title', 'status', 'created_at'])),
            'content' => ContentItem::whereIn('organization_id', $organizations)->limit(1000)->get()->map(fn (ContentItem $item) => $item->only(['id', 'title', 'status', 'created_at'])),
        ], ['exported_at' => now()->toIso8601String()]);
    }

    public function requestDeletion(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'confirm' => ['required', 'in:DELETE'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->update(['status' => 'pending_deletion']);
            $user->tokens()->delete();

            $this->audit->record($user, 'account.deletion_requested', [
                'subject_type' => 'user',
                'subject_id' => $user->id,
                'meta' => ['reason' => $data['reason'] ?? null],
            ]);
        });

        return ApiResponse::ok([
            'status' => 'pending_deletion',
            'message' => 'درخواست حذف ثبت شد. تیم پشتیبانی در بازهٔ قانونی آن را بررسی می‌کند.',
        ]);
    }
}
