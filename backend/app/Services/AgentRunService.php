<?php

namespace App\Services;

use App\Enums\RunStatus;
use App\Enums\Workspace;
use App\Jobs\ProcessAgentRun;
use App\Models\AgentMessage;
use App\Models\AgentRun;
use App\Models\AgentThread;
use App\Models\Approval;
use App\Models\Artifact;
use App\Models\Organization;
use App\Models\Project;
use App\Models\RunStep;
use App\Models\SeoFinding;
use App\Models\User;
use App\Modules\Branding\Services\BrandingService;
use App\Modules\Care\Services\CareService;
use App\Modules\Content\Services\ContentService;
use App\Modules\Marketing\Services\MarketingService;
use App\Modules\Optimize\Services\OptimizeService;
use App\Modules\Seo\Services\SeoAuditService;
use App\Modules\WebDesign\Services\WebDesignService;
use App\Modules\Workflow\Services\WorkflowService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AgentRunService
{
    public function __construct(
        private readonly CreditService $credits,
        private readonly NotificationService $notifications,
        private readonly SeoAuditService $seo,
        private readonly OptimizeService $optimize,
        private readonly CareService $care,
        private readonly ContentService $content,
        private readonly BrandingService $branding,
        private readonly WebDesignService $web,
        private readonly MarketingService $marketing,
        private readonly WorkflowService $workflow,
        private readonly KnowledgeService $knowledge,
    ) {}

    public function estimate(Workspace $workspace): int
    {
        return match ($workspace) {
            Workspace::Seo => 12,
            Workspace::Optimize => 10,
            Workspace::Care => 6,
            Workspace::Content => 14,
            Workspace::Branding => 18,
            Workspace::Web => 18,
            Workspace::Marketing => 12,
            Workspace::Workflow => 5,
            Workspace::General => 2,
        };
    }

    public function start(
        Organization $organization,
        ?Project $project,
        User $user,
        Workspace $workspace,
        string $prompt,
        ?AgentThread $thread = null,
        string $mode = 'agent',
    ): AgentRun {
        $this->validateScope($workspace, $project);

        $cost = $this->estimate($workspace);
        $idempotency = $thread?->id ? 'run:'.$thread->id.':'.md5($prompt).':'.now()->timestamp : null;

        $thread ??= AgentThread::create([
            'organization_id' => $organization->id,
            'project_id' => $project?->id,
            'user_id' => $user->id,
            'workspace' => $workspace->value,
            'mode' => $mode,
            'title' => mb_substr($prompt, 0, 90),
        ]);

        $reservation = $this->credits->reserve(
            $organization,
            $cost,
            'اجرای '.$workspace->label(),
            'run:'.$thread->id.':'.md5($prompt).':'.now()->timestamp,
            $project?->id,
            $user,
        );

        $run = AgentRun::create([
            'organization_id' => $organization->id,
            'project_id' => $project?->id,
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'workspace' => $workspace->value,
            'title' => mb_substr($prompt, 0, 160),
            'status' => RunStatus::Queued->value,
            'estimated_credits' => $cost,
            'input' => ['prompt' => $prompt, 'mode' => $mode, 'reservation_id' => $reservation->id],
        ]);

        AgentMessage::create([
            'thread_id' => $thread->id,
            'role' => 'user',
            'content' => $prompt,
            'status' => 'complete',
        ]);

        $thread->update([
            'last_message_at' => now(),
            'title' => $thread->title ?: mb_substr($prompt, 0, 90),
        ]);

        $this->seedSteps($run, $workspace);

        ProcessAgentRun::dispatch($run->id);

        return $run->fresh();
    }

    public function process(AgentRun $run): void
    {
        $run->update(['status' => RunStatus::Running->value, 'progress' => 5, 'started_at' => now()]);

        try {
            $workspace = Workspace::from($run->workspace);
            $project = $run->project_id ? Project::find($run->project_id) : null;
            $user = User::find($run->user_id);
            $prompt = (string) ($run->input['prompt'] ?? '');

            $this->markStep($run, 0, 'running');

            $result = match ($workspace) {
                Workspace::Seo => $this->runSeo($run, $project, $user, $prompt),
                Workspace::Optimize => $this->runOptimize($run, $project, $prompt),
                Workspace::Care => $this->runCare($run, $project, $prompt),
                Workspace::Content => $this->runContent($run, $project, $user, $prompt),
                Workspace::Branding => $this->runBranding($run, $project, $prompt),
                Workspace::Web => $this->runWeb($run, $project, $prompt),
                Workspace::Marketing => $this->runMarketing($run, $project, $prompt),
                Workspace::Workflow => $this->runWorkflow($run, $project, $prompt),
                Workspace::General => $this->runGeneral($run, $project, $prompt),
            };

            $this->finish($run, $workspace, $result, $prompt);
        } catch (\Throwable $e) {
            $this->fail($run, $e->getMessage());
        }
    }

    private function runSeo(AgentRun $run, ?Project $project, ?User $user, string $prompt): array
    {
        $site = $this->requireSite($project);
        $this->markStep($run, 0, 'done', 'دریافت نقشهٔ سایت');
        $this->markStep($run, 1, 'running');

        $audit = $this->seo->run($project, $site);

        $this->markStep($run, 1, 'done', $audit->pages_crawled.' صفحه خزش شد');
        $this->markStep($run, 2, 'done', $audit->issues_found.' یافته ثبت شد');
        $this->markStep($run, 3, 'done', 'دادهٔ جست‌وجو بررسی شد');
        $this->markStep($run, 4, 'done', 'امتیاز: '.$audit->score.' از ۱۰۰');

        $critical = $project->findings()->where('audit_id', $audit->id)->where('severity', 'critical')->count();
        $high = $project->findings()->where('audit_id', $audit->id)->where('severity', 'high')->count();

        return [
            'summary' => "بررسی سئوی «{$project->name}» کامل شد. {$audit->pages_crawled} صفحه بررسی شد و امتیاز کلی {$audit->score} از ۱۰۰ است. {$critical} مشکل بحرانی و {$high} مشکل مهم پیدا شد.",
            'artifact' => [
                'type' => 'report',
                'title' => 'گزارش بررسی سئو — '.$audit->started_at?->format('Y/m/d'),
                'content' => $this->seoReportText($audit),
            ],
            'data' => ['audit_id' => $audit->id, 'score' => $audit->score],
        ];
    }

    private function runOptimize(AgentRun $run, ?Project $project, string $prompt): array
    {
        $site = $this->requireSite($project);
        $this->markStep($run, 0, 'done', 'اتصال به سایت');
        $this->markStep($run, 1, 'running');

        $check = $this->optimize->runTechnicalCheck($project, $site);

        $this->markStep($run, 1, 'done', 'امتیاز فنی: '.$check->score);
        $this->markStep($run, 2, 'done', 'بررسی سرعت و موبایل');
        $this->markStep($run, 3, 'done', 'اصلاحات پیشنهادی آماده شد');
        $this->markStep($run, 4, 'done', 'گزارش ساخته شد');

        return [
            'summary' => "بررسی فنی «{$project->name}» کامل شد. امتیاز فنی {$check->score} از ۱۰۰ است. ".count($check->issues ?? []).' مورد نیازمند اصلاح پیدا شد.',
            'artifact' => [
                'type' => 'report',
                'title' => 'گزارش بهینه‌سازی فنی',
                'content' => $this->optimize->reportText($check),
            ],
            'data' => ['check_id' => $check->id, 'score' => $check->score],
        ];
    }

    private function runCare(AgentRun $run, ?Project $project, string $prompt): array
    {
        $site = $this->requireSite($project);
        $this->markStep($run, 0, 'done', 'اتصال به سایت');
        $this->markStep($run, 1, 'running');

        $report = $this->care->runChecks($project, $site);

        $this->markStep($run, 1, 'done', 'بررسی سلامت انجام شد');
        $this->markStep($run, 2, 'done', $report['incidents'].' رخداد ثبت شد');
        $this->markStep($run, 3, 'done', 'گزارش آماده شد');

        return [
            'summary' => $report['summary'],
            'artifact' => [
                'type' => 'report',
                'title' => 'گزارش سلامت سایت',
                'content' => $report['text'],
            ],
            'data' => $report,
        ];
    }

    private function runContent(AgentRun $run, ?Project $project, ?User $user, string $prompt): array
    {
        $this->markStep($run, 0, 'running');
        $item = $this->content->generate($run->organization_id, $project, $user, $prompt);

        $this->markStep($run, 0, 'done', 'بریف محتوا آماده شد');
        $this->markStep($run, 1, 'done', 'پیش‌نویس تولید شد');
        $this->markStep($run, 2, 'done', 'بازبینی کیفیت انجام شد');
        $this->markStep($run, 3, 'done', 'در کتابخانه ذخیره شد');

        return [
            'summary' => "پیش‌نویس «{$item->title}» آماده شد و در کتابخانهٔ محتوا ذخیره شد. امتیاز کیفیت: {$item->score} از ۱۰۰.",
            'artifact' => [
                'type' => 'article',
                'title' => $item->title,
                'content' => $item->body,
                'meta' => ['content_item_id' => $item->id],
            ],
            'data' => ['content_item_id' => $item->id],
        ];
    }

    private function runBranding(AgentRun $run, ?Project $project, string $prompt): array
    {
        $this->markStep($run, 0, 'running');
        $kit = $this->branding->generate($project, $prompt);

        foreach ([0, 1, 2, 3] as $i) {
            $this->markStep($run, $i, 'done', ['کشف برند', 'مسیر بصری', 'انتخاب هویت', 'راهنمای برند'][$i] ?? 'تکمیل شد');
        }

        return [
            'summary' => "هویت برند «{$project->name}» آماده شد: پالت رنگ، تایپوگرافی، لحن و راهنمای استفاده.",
            'artifact' => [
                'type' => 'brand_kit',
                'title' => 'کیت برند '.$kit->name,
                'content' => json_encode($kit->guidelines, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'meta' => ['brand_kit_id' => $kit->id],
            ],
            'data' => ['brand_kit_id' => $kit->id],
        ];
    }

    private function runWeb(AgentRun $run, ?Project $project, string $prompt): array
    {
        $this->markStep($run, 0, 'running');
        $webProject = $this->web->generate($project, $prompt);

        foreach ([0, 1, 2, 3] as $i) {
            $this->markStep($run, $i, 'done', ['بریف', 'نقشهٔ سایت', 'ساخت صفحات', 'آمادهٔ بازبینی'][$i] ?? 'تکمیل شد');
        }

        return [
            'summary' => "ساختار سایت «{$project->name}» آماده شد: ".count($webProject->sitemap ?? []).' صفحه پیشنهادی و '.$webProject->pages()->count().' پیش‌نویس صفحه.',
            'artifact' => [
                'type' => 'page',
                'title' => 'ساختار سایت '.$webProject->name,
                'content' => json_encode($webProject->sitemap, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'meta' => ['web_project_id' => $webProject->id],
            ],
            'data' => ['web_project_id' => $webProject->id],
        ];
    }

    private function runMarketing(AgentRun $run, ?Project $project, string $prompt): array
    {
        $this->markStep($run, 0, 'running');
        $campaign = $this->marketing->generate($project, $prompt);

        foreach ([0, 1, 2, 3] as $i) {
            $this->markStep($run, $i, 'done', ['تحقیق', 'استراتژی', 'اجرا', 'اندازه‌گیری'][$i] ?? 'تکمیل شد');
        }

        return [
            'summary' => "کمپین «{$campaign->name}» طراحی شد با بودجهٔ پیشنهادی و کانال‌های مشخص.",
            'artifact' => [
                'type' => 'document',
                'title' => 'پلن کمپین '.$campaign->name,
                'content' => json_encode($campaign->plan, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'meta' => ['campaign_id' => $campaign->id],
            ],
            'data' => ['campaign_id' => $campaign->id],
        ];
    }

    private function runWorkflow(AgentRun $run, ?Project $project, string $prompt): array
    {
        $this->markStep($run, 0, 'running');
        $workflow = $this->workflow->draftFromPrompt($run->organization_id, $project, $prompt);

        foreach ([0, 1, 2, 3] as $i) {
            $this->markStep($run, $i, 'done', ['انتخاب قالب', 'اتصال ابزارها', 'اجرا', 'بهینه‌سازی'][$i] ?? 'تکمیل شد');
        }

        return [
            'summary' => "ورک‌فلوی «{$workflow->name}» ساخته شد و آمادهٔ فعال‌سازی و اجرای آزمایشی است.",
            'artifact' => [
                'type' => 'workflow',
                'title' => $workflow->name,
                'content' => json_encode($workflow->latestVersion?->definition ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'meta' => ['workflow_id' => $workflow->id],
            ],
            'data' => ['workflow_id' => $workflow->id],
        ];
    }

    private function runGeneral(AgentRun $run, ?Project $project, string $prompt): array
    {
        $org = \App\Models\Organization::find($run->organization_id);
        $this->markStep($run, 0, 'done', 'بررسی حساب');
        $this->markStep($run, 1, 'done', 'جمع‌آوری خلاصه');

        $summary = $this->knowledge->accountSummary($org, $project);

        return [
            'summary' => $summary,
            'artifact' => null,
            'data' => [],
        ];
    }

    private function finish(AgentRun $run, Workspace $workspace, array $result, string $prompt): void
    {
        DB::transaction(function () use ($run, $workspace, $result, $prompt) {
            $cost = min((int) $run->estimated_credits, (int) $run->estimated_credits);
            $run->update([
                'status' => RunStatus::Completed->value,
                'progress' => 100,
                'cost_credits' => $cost,
                'output' => ['summary' => $result['summary'], 'data' => $result['data'] ?? []],
                'finished_at' => now(),
            ]);

            if (! empty($result['artifact'])) {
                Artifact::create([
                    'organization_id' => $run->organization_id,
                    'project_id' => $run->project_id,
                    'run_id' => $run->id,
                    'type' => $result['artifact']['type'],
                    'title' => $result['artifact']['title'],
                    'content' => $result['artifact']['content'] ?? null,
                    'meta' => $result['artifact']['meta'] ?? null,
                    'status' => 'ready',
                ]);
            }

            AgentMessage::create([
                'thread_id' => $run->thread_id,
                'role' => 'agent',
                'content' => $result['summary'],
                'status' => 'complete',
                'run_id' => $run->id,
                'meta' => ['data' => $result['data'] ?? []],
            ]);

            if ($run->thread) {
                $run->thread->update(['last_message_at' => now()]);
            }

            $reservationId = $run->input['reservation_id'] ?? null;
            if ($reservationId) {
                $reservation = \App\Models\CreditReservation::find($reservationId);
                if ($reservation) {
                    $this->credits->capture($reservation);
                }
            }

            \App\Models\UsageEvent::create([
                'organization_id' => $run->organization_id,
                'project_id' => $run->project_id,
                'category' => $workspace->value,
                'reference_type' => 'agent_run',
                'reference_id' => $run->id,
                'credits' => $cost,
                'created_at' => now(),
            ]);
        });

        $this->notifications->notifyUser(
            User::find($run->user_id),
            $workspace->value,
            'اجرا کامل شد',
            mb_substr($result['summary'], 0, 180),
            '/app/threads/'.$run->thread_id,
            $run->organization_id,
        );
    }

    private function fail(AgentRun $run, string $message): void
    {
        DB::transaction(function () use ($run, $message) {
            $run->update([
                'status' => RunStatus::Failed->value,
                'error' => $message,
                'finished_at' => now(),
            ]);

            $this->markStep($run, (int) $run->steps()->where('status', 'running')->value('position'), 'failed', $message);

            $reservationId = $run->input['reservation_id'] ?? null;
            if ($reservationId) {
                $reservation = \App\Models\CreditReservation::find($reservationId);
                if ($reservation) {
                    $this->credits->release($reservation, 'بازگشت اعتبار اجرای ناموفق');
                }
            }

            if ($run->thread_id) {
                AgentMessage::create([
                    'thread_id' => $run->thread_id,
                    'role' => 'agent',
                    'content' => 'اجرا کامل نشد: '.$message,
                    'status' => 'failed',
                    'run_id' => $run->id,
                ]);
            }
        });
    }

    private function seedSteps(AgentRun $run, Workspace $workspace): void
    {
        $titles = match ($workspace) {
            Workspace::Seo => ['دریافت نقشهٔ سایت', 'خزش صفحات', 'تحلیل فنی و محتوا', 'دریافت دادهٔ جست‌وجو', 'اولویت‌بندی و گزارش'],
            Workspace::Optimize => ['اتصال به سایت', 'بررسی فنی', 'بررسی سرعت و موبایل', 'اصلاحات پیشنهادی', 'گزارش قبل/بعد'],
            Workspace::Care => ['اتصال به سایت', 'پایش سلامت', 'تشخیص رخداد', 'گزارش'],
            Workspace::Content => ['بریف و ساختار', 'پیش‌نویس', 'بازبینی کیفیت', 'ذخیره در کتابخانه'],
            Workspace::Branding => ['کشف برند', 'مسیر بصری', 'انتخاب هویت', 'راهنمای برند'],
            Workspace::Web => ['بریف', 'نقشهٔ سایت', 'ساخت صفحات', 'آمادهٔ بازبینی'],
            Workspace::Marketing => ['تحقیق', 'استراتژی', 'اجرا', 'اندازه‌گیری'],
            Workspace::Workflow => ['انتخاب قالب', 'اتصال ابزارها', 'اجرا', 'بهینه‌سازی'],
            Workspace::General => ['بررسی حساب', 'جمع‌آوری خلاصه'],
        };

        foreach ($titles as $i => $title) {
            RunStep::create([
                'run_id' => $run->id,
                'position' => $i,
                'title' => $title,
                'status' => 'pending',
                'detail' => 'در انتظار',
            ]);
        }
    }

    private function markStep(AgentRun $run, int $position, string $status, ?string $detail = null): void
    {
        $step = RunStep::where('run_id', $run->id)->where('position', $position)->first();
        if (! $step) {
            return;
        }

        $step->update([
            'status' => $status,
            'detail' => $detail ?? $step->detail,
            'started_at' => $status === 'running' ? ($step->started_at ?? now()) : $step->started_at,
            'finished_at' => in_array($status, ['done', 'failed'], true) ? now() : $step->finished_at,
            'duration_ms' => $step->started_at ? (int) $step->started_at->diffInMilliseconds(now()) : null,
        ]);

        $total = $run->steps()->count();
        $done = $run->steps()->whereIn('status', ['done', 'failed', 'skipped'])->count();
        $run->update(['progress' => $total > 0 ? min(99, (int) round(($done / $total) * 100)) : 0]);
    }

    private function validateScope(Workspace $workspace, ?Project $project): void
    {
        $flagKey = 'tool.'.$workspace->value;

        if (\App\Models\FeatureFlag::where('key', $flagKey)->exists() && ! \App\Models\FeatureFlag::enabled($flagKey, true)) {
            throw new RuntimeException('این ابزار در حال حاضر توسط مدیر غیرفعال شده است.');
        }

        if ($workspace->requiresProject() && ! $project) {
            throw new RuntimeException('این ابزار به یک پروژه نیاز دارد. ابتدا پروژه را انتخاب کنید.');
        }

        if ($workspace->requiresSite() && $project && $project->sites()->count() === 0) {
            throw new RuntimeException('برای این ابزار ابتدا سایت پروژه را متصل کنید.');
        }
    }

    private function requireSite(?Project $project): \App\Models\Site
    {
        $site = $project?->mainSite();

        if (! $project || ! $site) {
            throw new RuntimeException('برای این اجرا ابتدا یک سایت به پروژه متصل کنید.');
        }

        return $site;
    }

    private function seoReportText(\App\Models\SeoAudit $audit): string
    {
        $lines = [
            '# گزارش بررسی سئو',
            '',
            'امتیاز کلی: '.$audit->score.' از ۱۰۰',
            'صفحات بررسی‌شده: '.$audit->pages_crawled,
            'مشکلات یافته‌شده: '.$audit->issues_found,
            '',
            '## یافته‌های مهم',
        ];

        $findings = SeoFinding::where('audit_id', $audit->id)
            ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->limit(10)
            ->get();

        foreach ($findings as $finding) {
            $lines[] = '- ['.$finding->severity.'] '.$finding->title.' — '.$finding->page;
        }

        return implode("\n", $lines);
    }
}
