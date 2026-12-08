<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\CareCheck;
use App\Models\CareIncident;
use App\Models\Project;
use App\Models\Ticket;
use App\Services\AgentRunService;
use App\Modules\Care\Services\CareService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CareController extends Controller
{
    public function __construct(
        private readonly CareService $care,
        private readonly AgentRunService $agent,
    ) {}

    public function overview(Request $request, Project $project)
    {
        $site = $project->mainSite();

        $checks = CareCheck::where('project_id', $project->id)->latest('checked_at')->limit(20)->get();
        $incidents = CareIncident::where('project_id', $project->id)->latest()->limit(10)->get();

        return ApiResponse::ok([
            'site' => $site ? ['id' => $site->id, 'name' => $site->name, 'url' => $site->url, 'health_score' => $site->health_score] : null,
            'status' => $incidents->where('status', '!=', 'resolved')->count() > 0 ? 'attention' : 'healthy',
            'open_incidents' => $incidents->where('status', '!=', 'resolved')->count(),
            'last_checks' => $checks->groupBy('type')->map(fn ($group) => $group->first())->values(),
            'incidents' => $incidents,
            'uptime_checks' => CareCheck::where('project_id', $project->id)->where('type', 'uptime')->count(),
            'tickets_open' => Ticket::where('project_id', $project->id)->whereNotIn('status', ['closed', 'resolved'])->count(),
        ]);
    }

    public function runChecks(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('ابتدا سایت پروژه را متصل کنید.', 'site_required', 422);
        }

        try {
            $report = $this->care->runChecks($project, $site);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'checks_failed', 422);
        }

        return ApiResponse::ok($report);
    }

    public function backups(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('سایت متصل نیست.', 'site_required', 422);
        }

        $backups = \App\Models\Backup::where('site_id', $site->id)->latest()->paginate(20);

        return ApiResponse::paginated($backups);
    }

    public function createBackup(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('سایت متصل نیست.', 'site_required', 422);
        }

        try {
            $backup = $this->care->runBackup($project, $site, $request->user());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'backup_failed', 422);
        }

        return ApiResponse::created($backup);
    }

    public function checks(Request $request, Project $project)
    {
        $checks = CareCheck::where('project_id', $project->id)->latest('checked_at')->paginate(50);

        return ApiResponse::paginated($checks);
    }

    public function incidents(Request $request, Project $project)
    {
        $incidents = CareIncident::where('project_id', $project->id)->latest()->paginate(30);

        return ApiResponse::paginated($incidents);
    }

    public function incident(Request $request, Project $project, CareIncident $incident)
    {
        if ($incident->project_id !== $project->id) {
            return ApiResponse::error('رخداد پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($incident);
    }

    public function resolveIncident(Request $request, Project $project, CareIncident $incident)
    {
        if ($incident->project_id !== $project->id) {
            return ApiResponse::error('رخداد پیدا نشد.', 'not_found', 404);
        }

        if ($incident->status === 'resolved') {
            return ApiResponse::error('این رخداد قبلاً حل شده است.', 'already_resolved', 422);
        }

        $approval = Approval::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'requested_by' => $request->user()->id,
            'workspace' => 'care',
            'title' => 'اقدام برای: '.$incident->title,
            'description' => $incident->diagnosis,
            'reason' => $incident->action,
            'risk' => $incident->risk,
            'credits' => 2,
            'permissions' => ['care.recheck'],
            'rollback_available' => false,
            'status' => 'pending',
            'evidence' => implode("\n", $incident->evidence ?? []),
            'payload' => ['action' => 'care_action', 'incident_id' => $incident->id, 'action_type' => 'health_recheck'],
            'expires_at' => now()->addDays(3),
        ]);

        $incident->update(['status' => 'awaiting_approval', 'approval_id' => $approval->id]);

        return ApiResponse::created([
            'approval_id' => $approval->id,
            'message' => 'اقدام پیشنهاد شد. پس از تأیید شما اجرا می‌شود.',
        ]);
    }

    public function tickets(Request $request, Project $project)
    {
        $tickets = Ticket::where('project_id', $project->id)->latest()->paginate(30);

        return ApiResponse::paginated($tickets);
    }

    public function storeTicket(Request $request, Project $project)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:5000'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'category' => ['nullable', 'in:general,technical,billing,payment_receipt,incident'],
        ]);

        $ticket = Ticket::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'user_id' => $request->user()->id,
            'number' => 'TK-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
            'subject' => $data['subject'],
            'category' => $data['category'] ?? 'general',
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'open',
        ]);

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'role' => 'customer',
            'body' => $data['body'],
        ]);

        app(\App\Modules\Workflow\Services\WorkflowService::class)->dispatchEvent('ticket.created', $project->organization_id, [
            'ticket_id' => $ticket->id,
            'subject' => $ticket->subject,
            'priority' => $ticket->priority,
        ]);

        return ApiResponse::created($ticket);
    }

    public function ticket(Request $request, Project $project, Ticket $ticket)
    {
        if ($ticket->project_id !== $project->id) {
            return ApiResponse::error('تیکت پیدا نشد.', 'not_found', 404);
        }

        $ticket->load('messages');

        return ApiResponse::ok($ticket);
    }

    public function replyTicket(Request $request, Project $project, Ticket $ticket)
    {
        if ($ticket->project_id !== $project->id) {
            return ApiResponse::error('تیکت پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'role' => 'customer',
            'body' => $data['body'],
        ]);

        $ticket->update(['status' => 'open']);

        return ApiResponse::created($ticket->fresh()->load('messages'));
    }
}
