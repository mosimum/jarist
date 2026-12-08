<?php

namespace App\Modules\Workflow\Services;

use App\Models\Project;
use App\Models\UserNotification;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\WorkflowStep;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowVersion;
use App\Modules\Content\Services\ContentService;
use App\Modules\Seo\Services\SeoAuditService;
use App\Services\MediaGenerationService;
use App\Services\NotificationService;
use App\Services\SmsService;
use App\Services\WordPressConnectorService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WorkflowService
{
    public function __construct(
        private readonly ContentService $content,
        private readonly SeoAuditService $seo,
        private readonly NotificationService $notifications,
        private readonly SmsService $sms,
        private readonly MediaGenerationService $media,
        private readonly \App\Support\SafeHttpClient $http,
        private readonly WordPressConnectorService $wordpress,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function templates(): array
    {
        return WorkflowTemplate::where('is_active', true)->get()->map(fn (WorkflowTemplate $template) => [
            'id' => $template->id,
            'key' => $template->key,
            'name' => $template->name,
            'category' => $template->category,
            'description' => $template->description,
            'definition' => $template->definition,
        ])->values()->all();
    }

    public function draftFromPrompt(string $organizationId, ?Project $project, string $prompt): Workflow
    {
        $template = WorkflowTemplate::where('is_active', true)
            ->get()
            ->first(fn (WorkflowTemplate $t) => str_contains($prompt, $t->name) || str_contains($prompt, $t->category));

        $definition = $template?->definition ?? [
            'trigger' => ['type' => 'manual'],
            'steps' => [
                ['type' => 'notification', 'name' => 'اطلاع‌رسانی شروع'],
                ['type' => 'generate_content', 'name' => 'تولید محتوا'],
                ['type' => 'notification', 'name' => 'اطلاع‌رسانی پایان'],
            ],
        ];

        $workflow = Workflow::create([
            'organization_id' => $organizationId,
            'project_id' => $project?->id,
            'template_id' => $template?->id,
            'name' => $template?->name ?: 'ورک‌فلوی '.mb_substr($prompt, 0, 50),
            'description' => mb_substr($prompt, 0, 500),
            'scope' => $project ? 'project' : 'account',
            'status' => 'draft',
            'trigger_type' => $definition['trigger']['type'] ?? 'manual',
            'trigger_config' => $definition['trigger'] ?? [],
            'current_version' => 1,
        ]);

        $this->saveVersion($workflow, $definition);

        return $workflow->load('latestVersion');
    }

    public function saveVersion(Workflow $workflow, array $definition, ?string $userId = null): WorkflowVersion
    {
        $version = (int) $workflow->versions()->max('version') + 1;

        $record = WorkflowVersion::create([
            'workflow_id' => $workflow->id,
            'version' => $version,
            'definition' => $definition,
            'created_by' => $userId,
        ]);

        $workflow->update(['current_version' => $version]);

        return $record;
    }

    public function run(Workflow $workflow, string $trigger = 'manual', bool $dryRun = false, array $input = []): WorkflowRun
    {
        $definition = $workflow->latestVersion?->definition;

        if (! $definition) {
            throw new RuntimeException('این ورک‌فلو نسخهٔ اجرایی ندارد.');
        }

        $run = WorkflowRun::create([
            'workflow_id' => $workflow->id,
            'organization_id' => $workflow->organization_id,
            'status' => $dryRun ? 'completed' : 'running',
            'trigger' => $trigger,
            'input' => $input,
            'started_at' => now(),
        ]);

        $results = [];

        DB::beginTransaction();

        try {
            foreach ($definition['steps'] as $position => $step) {
                $stepRecord = WorkflowStep::create([
                    'run_id' => $run->id,
                    'position' => $position,
                    'type' => $step['type'],
                    'name' => $step['name'] ?? $step['type'],
                    'status' => 'running',
                    'config' => $step,
                ]);

                if ($dryRun) {
                    $result = ['dry_run' => true, 'would_execute' => $step['type']];
                } else {
                    $attempt = 0;
                    do {
                        try {
                            $result = $this->executeStep($workflow, $step);
                            break;
                        } catch (\Throwable $e) {
                            $attempt++;
                            if ($attempt >= 2) {
                                throw $e;
                            }
                            usleep(300000);
                        }
                    } while (true);
                }

                $stepRecord->update([
                    'status' => 'done',
                    'result' => $result,
                    'duration_ms' => 0,
                ]);

                $results[] = ['step' => $step['name'] ?? $step['type'], 'result' => $result];
            }

            $run->update([
                'status' => 'completed',
                'output' => ['steps' => $results, 'dry_run' => $dryRun],
                'finished_at' => now(),
            ]);

            $workflow->update(['last_run_at' => now()]);
            $this->scheduleNext($workflow);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $run->update(['status' => 'failed', 'error' => $e->getMessage(), 'finished_at' => now()]);
            throw $e;
        }

        return $run->fresh(['steps']);
    }

    public function scheduleNext(Workflow $workflow): void
    {
        if ($workflow->trigger_type !== 'schedule') {
            return;
        }

        $cron = $workflow->trigger_config['cron'] ?? null;

        if (! $cron || ! class_exists(\Cron\CronExpression::class)) {
            return;
        }

        try {
            $next = \Cron\CronExpression::factory($cron)->getNextRunDate(now(), 0, false, 'Asia/Tehran');
            $workflow->update(['next_run_at' => \Carbon\Carbon::instance($next)]);
        } catch (\Throwable) {
            // invalid cron: leave next_run_at unchanged
        }
    }

    public function dispatchEvent(string $event, string $organizationId, array $payload = []): void
    {
        $workflows = Workflow::where('organization_id', $organizationId)
            ->where('status', 'active')
            ->where('trigger_type', 'event')
            ->get()
            ->filter(fn (Workflow $workflow) => ($workflow->trigger_config['event'] ?? null) === $event);

        foreach ($workflows as $workflow) {
            try {
                $this->run($workflow, 'event', false, $payload);
            } catch (\Throwable) {
                // logged inside run
            }
        }
    }

    private function executeStep(Workflow $workflow, array $step): array
    {
        return match ($step['type']) {
            'notification' => $this->stepNotification($workflow, $step),
            'notify_user' => $this->stepNotification($workflow, $step),
            'generate_content' => $this->stepContent($workflow, $step),
            'run_seo_audit' => $this->stepSeo($workflow),
            'send_email' => $this->stepEmail($step),
            'send_sms' => $this->stepSms($step),
            'http_get' => $this->stepHttp($step),
            'generate_image' => $this->stepImage($workflow, $step),
            'publish_content' => $this->stepPublishContent($workflow, $step),
            'create_ticket' => $this->stepTicket($workflow, $step),
            'condition' => $this->stepCondition($step),
            'delay' => ['skipped' => true, 'reason' => 'delay در اجرای همگام نادیده گرفته شد'],
            default => ['skipped' => true, 'reason' => 'نوع مرحله پشتیبانی نمی‌شود.'],
        };
    }

    private function stepEmail(array $step): array
    {
        $to = $step['to'] ?? null;
        $subject = $step['subject'] ?? 'اعلان جاریست';
        $body = $step['body'] ?? $step['message'] ?? '';

        if (! $to) {
            return ['skipped' => true, 'reason' => 'گیرنده مشخص نیست'];
        }

        \Illuminate\Support\Facades\Mail::raw($body, function ($message) use ($to, $subject) {
            $message->to($to)->subject($subject);
        });

        return ['sent_to' => $to];
    }

    private function stepSms(array $step): array
    {
        $phone = $step['phone'] ?? null;
        $message = $step['message'] ?? $step['body'] ?? '';

        if (! $phone || $message === '') {
            return ['skipped' => true, 'reason' => 'شماره یا متن مشخص نیست'];
        }

        $ok = $this->sms->send($phone, $message, 'workflow');

        return ['sent' => $ok];
    }

    private function stepHttp(array $step): array
    {
        $url = $step['url'] ?? null;

        if (! $url) {
            return ['skipped' => true, 'reason' => 'URL مشخص نیست'];
        }

        $response = $this->http->get($url, 200_000, 15, 3);

        return ['status' => $response['status'], 'url' => $response['url']];
    }

    private function stepImage(Workflow $workflow, array $step): array
    {
        $assets = $this->media->generate(
            $workflow->organization_id,
            $workflow->project,
            null,
            'image',
            $step['prompt'] ?? 'A clean editorial image for '.$workflow->name,
        );

        return ['asset_ids' => array_map(fn ($asset) => $asset->id, $assets)];
    }

    private function stepPublishContent(Workflow $workflow, array $step): array
    {
        $item = \App\Models\ContentItem::find($step['content_item_id'] ?? null);
        $site = $workflow->project?->mainSite();

        if (! $item || ! $site) {
            return ['skipped' => true, 'reason' => 'محتوا یا سایت موجود نیست'];
        }

        $result = $this->wordpress->createPage($site, [
            'title' => $item->title,
            'slug' => $item->slug ?: 'content-'.$item->id,
            'content' => $item->body ?? '',
            'status' => 'draft',
        ]);

        $item->update(['status' => 'approved']);

        return ['post_id' => $result['id'] ?? null, 'url' => $result['url'] ?? null];
    }

    private function stepTicket(Workflow $workflow, array $step): array
    {
        $ticket = \App\Models\Ticket::create([
            'organization_id' => $workflow->organization_id,
            'project_id' => $workflow->project_id,
            'number' => 'WF-'.strtoupper(\Illuminate\Support\Str::random(6)),
            'subject' => $step['subject'] ?? 'تیکت خودکار '.$workflow->name,
            'category' => 'general',
            'priority' => $step['priority'] ?? 'normal',
            'status' => 'open',
        ]);

        return ['ticket_id' => $ticket->id];
    }

    private function stepCondition(array $step): array
    {
        $field = $step['field'] ?? null;
        $expected = $step['equals'] ?? null;
        $actual = $step['value'] ?? null;

        return ['condition' => $field, 'passed' => $actual === $expected];
    }

    private function stepNotification(Workflow $workflow, array $step): array
    {
        $members = \App\Models\Membership::where('organization_id', $workflow->organization_id)->pluck('user_id');

        foreach ($members as $userId) {
            UserNotification::create([
                'user_id' => $userId,
                'organization_id' => $workflow->organization_id,
                'type' => 'workflow',
                'title' => $step['name'] ?? 'اجرای ورک‌فلو',
                'body' => $step['message'] ?? 'ورک‌فلوی «'.$workflow->name.'» اجرا شد.',
                'action_url' => '/app/workflow',
            ]);
        }

        return ['notified' => $members->count()];
    }

    private function stepContent(Workflow $workflow, array $step): array
    {
        $item = $this->content->generate(
            $workflow->organization_id,
            $workflow->project,
            null,
            $step['prompt'] ?? 'محتوای هفتگی برای پروژه',
        );

        return ['content_item_id' => $item->id, 'title' => $item->title];
    }

    private function stepSeo(Workflow $workflow): array
    {
        if (! $workflow->project || ! $workflow->project->mainSite()) {
            return ['skipped' => true, 'reason' => 'سایت متصل نیست.'];
        }

        $audit = $this->seo->run($workflow->project, $workflow->project->mainSite());

        return ['audit_id' => $audit->id, 'score' => $audit->score];
    }
}
