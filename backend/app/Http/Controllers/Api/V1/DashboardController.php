<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentRun;
use App\Models\Approval;
use App\Models\Artifact;
use App\Models\AuditLog;
use App\Models\CreditLedger;
use App\Models\Invoice;
use App\Models\Project;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function overview(Request $request)
    {
        $organization = $request->attributes->get('organization');
        $projectId = $request->query('project_id');

        $projects = Project::where('organization_id', $organization->id)->whereNull('archived_at');
        $approvals = Approval::where('organization_id', $organization->id)->where('status', 'pending');
        $runs = AgentRun::where('organization_id', $organization->id);

        if ($projectId) {
            $projects->where('id', $projectId);
            $approvals->where('project_id', $projectId);
            $runs->where('project_id', $projectId);
        }

        $monthStart = now()->startOfMonth();

        $usageByWorkspace = AgentRun::where('organization_id', $organization->id)
            ->where('created_at', '>=', $monthStart)
            ->selectRaw('workspace, count(*) as runs, sum(cost_credits) as credits')
            ->groupBy('workspace')
            ->get();

        $activity = AuditLog::where('organization_id', $organization->id)
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'title' => $this->actionLabel($log->action),
                'detail' => $log->meta['detail'] ?? ($log->after ? json_encode($log->after, JSON_UNESCAPED_UNICODE) : null),
                'created_at' => $log->created_at,
            ]);

        $recentRuns = $runs->latest()->limit(6)->get()->map(fn (AgentRun $run) => [
            'id' => $run->id,
            'title' => $run->title,
            'workspace' => $run->workspace,
            'status' => $run->status,
            'progress' => $run->progress,
            'credits' => $run->cost_credits,
            'created_at' => $run->created_at,
        ]);

        $artifacts = Artifact::where('organization_id', $organization->id)
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->latest()->limit(6)->get()
            ->map(fn (Artifact $artifact) => [
                'id' => $artifact->id,
                'type' => $artifact->type,
                'title' => $artifact->title,
                'created_at' => $artifact->created_at,
            ]);

        return ApiResponse::ok([
            'credits' => (int) $organization->credit_balance,
            'plan' => $organization->activeSubscription()?->load('plan')?->plan?->only(['key', 'name', 'credits', 'period']),
            'projects_count' => (clone $projects)->count(),
            'pending_approvals' => (clone $approvals)->count(),
            'active_runs' => (clone $runs)->whereIn('status', ['queued', 'running', 'awaiting_approval'])->count(),
            'total_runs' => (clone $runs)->count(),
            'credits_used_this_month' => (int) AgentRun::where('organization_id', $organization->id)
                ->where('created_at', '>=', $monthStart)->sum('cost_credits'),
            'usage_by_workspace' => $usageByWorkspace,
            'recent_runs' => $recentRuns,
            'recent_activity' => $activity,
            'recent_artifacts' => $artifacts,
            'open_invoices' => Invoice::where('organization_id', $organization->id)->where('status', 'open')->count(),
            'ledger_this_month' => CreditLedger::where('organization_id', $organization->id)
                ->where('created_at', '>=', $monthStart)->latest('created_at')->limit(5)->get(),
        ]);
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'auth.login' => 'ورود به حساب',
            'project.created' => 'پروژهٔ جدید ساخته شد',
            'project.updated' => 'اطلاعات پروژه به‌روز شد',
            'site.created' => 'سایت متصل شد',
            'site.verified' => 'سایت بررسی شد',
            'invoice.paid' => 'فاکتور پرداخت شد',
            'payment.paid' => 'پرداخت موفق',
            'payment.initiated' => 'پرداخت آغاز شد',
            'receipt.submitted' => 'رسید پرداخت ارسال شد',
            'content.generated' => 'محتوای جدید تولید شد',
            'approval.approved' => 'تأیید انجام شد',
            'approval.rejected' => 'پیشنهاد رد شد',
            default => $action,
        };
    }
}
