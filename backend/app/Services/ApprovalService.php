<?php

namespace App\Services;

use App\Modules\Care\Services\SiteHealthService;
use App\Modules\Workflow\Services\WorkflowService;
use App\Enums\ApprovalStatus;
use App\Models\Approval;
use App\Models\CareAction;
use App\Models\CareIncident;
use App\Models\ContentItem;
use App\Models\Project;
use App\Models\SeoChange;
use App\Models\SeoFinding;
use App\Models\SeoFix;
use App\Models\Site;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApprovalService
{
    public function __construct(
        private readonly WordPressConnectorService $wordpress,
        private readonly SiteHealthService $health,
        private readonly AuditLogService $audit,
    ) {}

    public function approve(Approval $approval, User $user, ?string $note = null): Approval
    {
        if ($approval->status !== ApprovalStatus::Pending) {
            throw new RuntimeException('این درخواست قبلاً بررسی شده است.');
        }

        DB::transaction(function () use ($approval, $user, $note) {
            $this->apply($approval, $user);

            $approval->update([
                'status' => 'approved',
                'decided_by' => $user->id,
                'decided_at' => now(),
                'review_note' => $note,
            ]);

            $this->audit->record($user, 'approval.approved', [
                'organization_id' => $approval->organization_id,
                'project_id' => $approval->project_id,
                'subject_type' => 'approval',
                'subject_id' => $approval->id,
                'after' => ['title' => $approval->title],
            ]);
        });

        return $approval->fresh();
    }

    public function reject(Approval $approval, User $user, ?string $note = null): Approval
    {
        if ($approval->status !== ApprovalStatus::Pending) {
            throw new RuntimeException('این درخواست قبلاً بررسی شده است.');
        }

        $approval->update([
            'status' => 'rejected',
            'decided_by' => $user->id,
            'decided_at' => now(),
            'review_note' => $note,
        ]);

        if ($approval->run_id) {
            $run = $approval->run;
            $run?->update(['status' => 'completed', 'finished_at' => now(), 'progress' => 100]);
        }

        $this->audit->record($user, 'approval.rejected', [
            'organization_id' => $approval->organization_id,
            'project_id' => $approval->project_id,
            'subject_type' => 'approval',
            'subject_id' => $approval->id,
        ]);

        return $approval->fresh();
    }

    private function apply(Approval $approval, User $user): void
    {
        $payload = $approval->payload ?? [];
        $action = $payload['action'] ?? 'generic';

        match ($action) {
            'seo_fix' => $this->applySeoFix($approval, $payload, $user),
            'optimize_fix' => $this->applySeoFix($approval, $payload, $user),
            'product_fix' => $this->applyProductFix($approval, $payload),
            'web_publish' => $this->applyWebPublish($approval, $payload),
            'care_action' => $this->applyCareAction($approval, $payload, $user),
            'content_publish' => $this->applyContentPublish($payload),
            'workflow_activate' => $this->applyWorkflowActivate($payload),
            'workflow_dry_run' => null,
            default => null,
        };
    }

    private function applySeoFix(Approval $approval, array $payload, User $user): void
    {
        $finding = SeoFinding::find($payload['finding_id'] ?? null);
        $project = Project::find($approval->project_id);
        $site = $project?->mainSite();

        if (! $finding || ! $project || ! $site) {
            throw new RuntimeException('اطلاعات یافته یا سایت ناقص است.');
        }

        $fix = SeoFix::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'finding_id' => $finding->id,
            'approval_id' => $approval->id,
            'type' => $finding->fix_type ?? 'manual',
            'before' => ['page' => $finding->page, 'title' => $finding->title],
            'after' => $payload['changes'] ?? [],
            'status' => 'pending',
        ]);

        try {
            $result = $this->wordpress->updatePage($site, (string) $finding->page, $payload['changes'] ?? []);
            $beforeValues = $result['response']['before'] ?? [];
            $fix->update(['status' => 'applied', 'applied_at' => now()]);
            $finding->update(['status' => 'fixed']);

            foreach (($payload['changes'] ?? []) as $field => $value) {
                SeoChange::create([
                    'organization_id' => $project->organization_id,
                    'project_id' => $project->id,
                    'site_id' => $site->id,
                    'fix_id' => $fix->id,
                    'target' => $finding->page,
                    'field' => $field,
                    'old_value' => isset($beforeValues[$field]) ? (is_string($beforeValues[$field]) ? $beforeValues[$field] : json_encode($beforeValues[$field], JSON_UNESCAPED_UNICODE)) : null,
                    'new_value' => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE),
                    'diff' => ['before' => $beforeValues[$field] ?? null, 'after' => $value],
                    'status' => 'applied',
                ]);
            }
        } catch (\Throwable $e) {
            $fix->update(['status' => 'failed', 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    private function applyProductFix(Approval $approval, array $payload): void
    {
        $product = \App\Models\ProductSeo::find($payload['product_id'] ?? null);
        $project = Project::find($approval->project_id);
        $site = $project?->mainSite();

        if (! $product || ! $site) {
            throw new RuntimeException('محصول یا سایت پیدا نشد.');
        }

        $this->wordpress->updatePage($site, (string) $product->url, $payload['changes'] ?? []);

        $product->update([
            'meta_title' => $payload['changes']['meta_title'] ?? $product->meta_title,
            'meta_description' => $payload['changes']['meta_description'] ?? $product->meta_description,
            'images_missing_alt' => isset($payload['changes']['images_alt']) ? 0 : $product->images_missing_alt,
            'score' => min(100, $product->score + 20),
            'issues' => array_values(array_diff($product->issues ?? [], ['عنوان سئو ندارد', 'توضیحات متا ندارد', 'alt تصویر اصلی خالی است'])),
        ]);

        \App\Models\AuditLog::record('optimize.product_fixed', [
            'organization_id' => $approval->organization_id,
            'project_id' => $approval->project_id,
            'subject_type' => 'product_seo',
            'subject_id' => $product->id,
            'after' => $payload['changes'] ?? [],
        ]);
    }

    private function applyWebPublish(Approval $approval, array $payload): void
    {
        $webProject = \App\Models\WebProject::with('pages')->find($payload['web_project_id'] ?? null);
        $project = Project::find($approval->project_id);
        $site = $project?->mainSite();

        if (! $webProject || ! $site) {
            throw new RuntimeException('پروژه یا سایت پیدا نشد.');
        }

        foreach ($webProject->pages as $page) {
            $this->wordpress->createPage($site, [
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content ?? '',
                'status' => $payload['status'] ?? 'draft',
            ]);

            $page->update(['status' => ($payload['status'] ?? 'draft') === 'publish' ? 'published' : 'review']);
        }

        $webProject->update(['status' => 'published']);

        \App\Models\AuditLog::record('web.published', [
            'organization_id' => $approval->organization_id,
            'project_id' => $approval->project_id,
            'subject_type' => 'web_project',
            'subject_id' => $webProject->id,
        ]);
    }

    private function applyCareAction(Approval $approval, array $payload, User $user): void
    {
        $incident = CareIncident::find($payload['incident_id'] ?? null);

        if (! $incident) {
            throw new RuntimeException('رخداد پیدا نشد.');
        }

        CareAction::create([
            'organization_id' => $incident->organization_id,
            'incident_id' => $incident->id,
            'project_id' => $incident->project_id,
            'type' => $payload['action_type'] ?? 'health_recheck',
            'status' => 'done',
            'payload' => $payload,
            'result' => ['checked_at' => now()->toIso8601String()],
            'executed_at' => now(),
        ]);

        $incident->update(['status' => 'resolved', 'resolved_at' => now()]);
    }

    private function applyContentPublish(array $payload): void
    {
        $item = ContentItem::find($payload['content_item_id'] ?? null);

        if (! $item) {
            throw new RuntimeException('محتوای مورد نظر پیدا نشد.');
        }

        $redirect = $payload['channel'] ?? 'wordpress';

        if ($redirect === 'wordpress') {
            $site = Site::find($payload['site_id'] ?? null);
            $project = Project::find($item->project_id);

            if (! $site && $project) {
                $site = $project->mainSite();
            }

            if (! $site) {
                throw new RuntimeException('سایت متصل برای انتشار وجود ندارد.');
            }

            if (! $this->wordpress->isConnected($site)) {
                throw new RuntimeException('اتصال وردپرس برقرار نیست. انتشار انجام نشد؛ پس از اتصال دوباره تلاش کنید.');
            }
        }

        $item->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    private function applyWorkflowActivate(array $payload): void
    {
        $workflow = Workflow::find($payload['workflow_id'] ?? null);

        if (! $workflow) {
            throw new RuntimeException('ورک‌فلو پیدا نشد.');
        }

        $workflow->update(['status' => 'active']);
        app(WorkflowService::class)->scheduleNext($workflow);
    }
}
