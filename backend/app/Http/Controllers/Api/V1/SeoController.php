<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Enums\Workspace;
use App\Models\Artifact;
use App\Models\Approval;
use App\Models\Competitor;
use App\Models\ContentItem;
use App\Models\GscProperty;
use App\Models\Keyword;
use App\Models\KeywordCluster;
use App\Models\Project;
use App\Models\RankSnapshot;
use App\Models\SeoAudit;
use App\Models\SeoChange;
use App\Models\SeoFinding;
use App\Models\SeoPage;
use App\Services\AgentRunService;
use App\Services\CompetitorService;
use App\Modules\Seo\Services\GscService;
use App\Modules\Seo\Services\KeywordService;
use App\Modules\Seo\Services\SeoAuditService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SeoController extends Controller
{
    public function __construct(
        private readonly SeoAuditService $audits,
        private readonly KeywordService $keywords,
        private readonly CompetitorService $competitors,
        private readonly GscService $gsc,
        private readonly AgentRunService $agent,
    ) {}

    public function overview(Request $request, Project $project)
    {
        $site = $project->mainSite();
        $audit = SeoAudit::where('project_id', $project->id)->latest()->first();

        $findings = SeoFinding::where('project_id', $project->id)
            ->when($audit, fn ($q) => $q->where('audit_id', $audit->id));

        $bySeverity = (clone $findings)->selectRaw('severity, count(*) as count')->groupBy('severity')->pluck('count', 'severity');

        return ApiResponse::ok([
            'site' => $site ? [
                'id' => $site->id,
                'name' => $site->name,
                'url' => $site->url,
                'status' => $site->status,
                'health_score' => $site->health_score,
            ] : null,
            'audit' => $audit ? [
                'id' => $audit->id,
                'status' => $audit->status,
                'score' => $audit->score,
                'pages_crawled' => $audit->pages_crawled,
                'issues_found' => $audit->issues_found,
                'finished_at' => $audit->finished_at,
            ] : null,
            'findings' => [
                'total' => (clone $findings)->count(),
                'open' => (clone $findings)->where('status', 'open')->count(),
                'fixed' => (clone $findings)->where('status', 'fixed')->count(),
                'by_severity' => $bySeverity,
            ],
            'keywords' => [
                'total' => Keyword::where('project_id', $project->id)->count(),
                'opportunity_high' => Keyword::where('project_id', $project->id)->where('opportunity', '>=', 70)->count(),
                'clusters' => KeywordCluster::where('project_id', $project->id)->count(),
            ],
            'content' => [
                'total' => ContentItem::where('project_id', $project->id)->count(),
                'review' => ContentItem::where('project_id', $project->id)->where('status', 'review')->count(),
            ],
            'competitors' => Competitor::where('project_id', $project->id)->count(),
            'gsc' => $this->gsc->status($project),
            'recent_findings' => SeoFinding::where('project_id', $project->id)
                ->when($audit, fn ($q) => $q->where('audit_id', $audit->id))
                ->where('status', 'open')
                ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
                ->limit(8)->get()->map(fn (SeoFinding $f) => $this->findingPayload($f)),
        ]);
    }

    public function audits(Request $request, Project $project)
    {
        $audits = SeoAudit::where('project_id', $project->id)->latest()->paginate(20);

        return ApiResponse::paginated($audits);
    }

    public function audit(Request $request, Project $project, SeoAudit $audit)
    {
        if ($audit->project_id !== $project->id) {
            return ApiResponse::error('بررسی پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok([
            'audit' => $audit,
            'findings' => SeoFinding::where('audit_id', $audit->id)->get()->map(fn (SeoFinding $f) => $this->findingPayload($f)),
        ]);
    }

    public function runAudit(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('برای بررسی سئو ابتدا سایت پروژه را متصل کنید.', 'site_required', 422);
        }

        try {
            $run = $this->agent->start(
                $request->attributes->get('organization'),
                $project,
                $request->user(),
                Workspace::Seo,
                'بررسی کامل سئوی سایت',
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'run_failed', 422);
        }

        return ApiResponse::created([
            'run_id' => $run->id,
            'status' => $run->status,
            'audit_id' => $run->output['data']['audit_id'] ?? null,
        ]);
    }

    public function findings(Request $request, Project $project)
    {
        $query = SeoFinding::where('project_id', $project->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('severity'), fn ($q, $s) => $q->where('severity', $s))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c));

        $findings = $query->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->query('per_page', 30), 100));

        return ApiResponse::paginated($findings, fn (SeoFinding $f) => $this->findingPayload($f));
    }

    public function fixFinding(Request $request, Project $project, SeoFinding $finding)
    {
        if ($finding->project_id !== $project->id) {
            return ApiResponse::error('یافته پیدا نشد.', 'not_found', 404);
        }

        if ($finding->status === 'fixed') {
            return ApiResponse::error('این مورد قبلاً اصلاح شده است.', 'already_fixed', 422);
        }

        $changes = $this->proposedChanges($finding);

        if ($changes === []) {
            return ApiResponse::error('برای این مورد اصلاح خودکار تعریف نشده است.', 'no_auto_fix', 422);
        }

        $approval = Approval::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'requested_by' => $request->user()->id,
            'workspace' => 'seo',
            'title' => 'اصلاح: '.$finding->title,
            'description' => 'تغییر پیشنهادی برای '.$finding->page,
            'reason' => $finding->recommendation,
            'risk' => in_array($finding->severity, ['critical', 'high'], true) ? 'medium' : 'low',
            'credits' => 2,
            'permissions' => ['wordpress.update_page'],
            'rollback_available' => true,
            'status' => 'pending',
            'evidence' => $finding->evidence,
            'payload' => ['action' => 'seo_fix', 'finding_id' => $finding->id, 'changes' => $changes],
            'expires_at' => now()->addDays(7),
        ]);

        $finding->update(['status' => 'fixing']);

        return ApiResponse::created([
            'approval_id' => $approval->id,
            'changes' => $changes,
            'message' => 'پیشنهاد اصلاح آماده شد. پس از تأیید شما اعمال می‌شود.',
        ]);
    }

    public function ignoreFinding(Request $request, Project $project, SeoFinding $finding)
    {
        if ($finding->project_id !== $project->id) {
            return ApiResponse::error('یافته پیدا نشد.', 'not_found', 404);
        }

        $finding->update(['status' => 'ignored']);

        return ApiResponse::ok($this->findingPayload($finding->fresh()));
    }

    public function changes(Request $request, Project $project)
    {
        $changes = SeoChange::where('project_id', $project->id)
            ->latest()
            ->paginate(50);

        return ApiResponse::paginated($changes);
    }

    public function rollbackChange(Request $request, Project $project, SeoChange $change)
    {
        if ($change->project_id !== $project->id) {
            return ApiResponse::error('تغییر پیدا نشد.', 'not_found', 404);
        }

        if ($change->status !== 'applied' || blank($change->old_value)) {
            return ApiResponse::error('این تغییر قابل بازگشت نیست (مقدار قبلی ثبت نشده است).', 'not_reversible', 422);
        }

        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('سایت متصل نیست.', 'site_required', 422);
        }

        try {
            app(\App\Services\WordPressConnectorService::class)->updatePage($site, (string) $change->target, [
                $change->field => $change->old_value,
            ]);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'rollback_failed', 422);
        }

        $newValue = $change->new_value;
        $change->update(['status' => 'reverted', 'reverted_at' => now(), 'new_value' => $change->old_value, 'old_value' => $newValue]);

        if ($change->fix_id) {
            \App\Models\SeoFix::where('id', $change->fix_id)->update(['status' => 'rolled_back']);
            \App\Models\SeoFinding::where('id', \App\Models\SeoFix::where('id', $change->fix_id)->value('finding_id'))
                ->update(['status' => 'open']);
        }

        \App\Models\AuditLog::record('seo.change_rolled_back', [
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'subject_type' => 'seo_change',
            'subject_id' => $change->id,
        ]);

        return ApiResponse::ok(['rolled_back' => true, 'change' => $change->fresh()]);
    }

    public function keywords(Request $request, Project $project)
    {
        $keywords = Keyword::where('project_id', $project->id)
            ->when($request->query('q'), fn ($q, $term) => $q->where('keyword', 'like', '%'.$term.'%'))
            ->when($request->query('intent'), fn ($q, $i) => $q->where('intent', $i))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('opportunity')
            ->paginate(min((int) $request->query('per_page', 40), 200));

        return ApiResponse::paginated($keywords);
    }

    public function discoverKeywords(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('برای کشف کلمه ابتدا سایت را متصل کنید.', 'site_required', 422);
        }

        try {
            $result = $this->keywords->discover($project, $site, (int) $request->query('limit', 40));
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'discovery_failed', 422);
        }

        return ApiResponse::ok($result);
    }

    public function competitors(Request $request, Project $project)
    {
        $items = Competitor::where('project_id', $project->id)->orderByDesc('shared_keywords')->get();

        return ApiResponse::ok($items);
    }

    public function addCompetitor(Request $request, Project $project)
    {
        $data = $request->validate(['domain' => ['required', 'string', 'max:190']]);

        try {
            $competitor = $this->competitors->add($project, $data['domain']);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'competitor_failed', 422);
        }

        return ApiResponse::created($competitor);
    }

    public function analyzeCompetitor(Request $request, Project $project, Competitor $competitor)
    {
        if ($competitor->project_id !== $project->id) {
            return ApiResponse::error('رقیب پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($this->competitors->analyze($project, $competitor));
    }

    public function content(Request $request, Project $project)
    {
        $items = ContentItem::where('project_id', $project->id)->latest()->paginate(30);

        return ApiResponse::paginated($items);
    }

    public function rank(Request $request, Project $project)
    {
        $snapshots = RankSnapshot::where('project_id', $project->id)
            ->with('keyword:id,keyword')
            ->latest('date')
            ->paginate(50);

        return ApiResponse::paginated($snapshots);
    }

    public function reports(Request $request, Project $project)
    {
        $reports = Artifact::where('project_id', $project->id)
            ->whereIn('type', ['report', 'article'])
            ->latest()->paginate(20);

        return ApiResponse::paginated($reports);
    }

    public function indexNow(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('سایت متصل نیست.', 'site_required', 422);
        }

        $data = $request->validate([
            'urls' => ['nullable', 'array'],
            'urls.*' => ['url'],
        ]);

        $urls = $data['urls'] ?? [];

        if ($urls === []) {
            $urls = SeoPage::query()
                ->whereHas('audit', fn ($q) => $q->where('project_id', $project->id))
                ->latest()
                ->limit(50)
                ->pluck('url')
                ->all();
        }

        try {
            $submission = app(\App\Modules\Seo\Services\IndexNowService::class)->submit($site, $urls);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'indexnow_failed', 422);
        }

        return ApiResponse::ok([
            'id' => $submission->id,
            'status' => $submission->status,
            'response_status' => $submission->response_status,
            'count' => count($urls),
        ]);
    }

    public function importGsc(Request $request, Project $project)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');

        if (! $handle) {
            return ApiResponse::error('فایل قابل خواندن نیست.', 'invalid_file', 422);
        }

        $header = fgetcsv($handle);
        $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header ?: []);
        $index = array_flip($header);

        $get = function (array $row, array $keys) use ($index) {
            foreach ($keys as $key) {
                if (isset($index[$key], $row[$index[$key]])) {
                    return trim((string) $row[$index[$key]]);
                }
            }

            return null;
        };

        $property = \App\Models\GscProperty::firstOrCreate(
            ['project_id' => $project->id, 'property' => 'manual-import'],
            ['organization_id' => $project->organization_id, 'status' => 'connected'],
        );

        $count = 0;
        $date = now()->toDateString();

        while (($row = fgetcsv($handle)) !== false) {
            $query = $get($row, ['query', 'top queries', 'queries', 'کلمه', 'عبارت']);
            $page = $get($row, ['page', 'top pages', 'url', 'صفحه']);
            $clicks = (int) ($get($row, ['clicks', 'کلیک']) ?? 0);
            $impressions = (int) ($get($row, ['impressions', 'نمایش']) ?? 0);
            $ctr = (float) str_replace('%', '', (string) ($get($row, ['ctr']) ?? 0));
            $position = (float) ($get($row, ['position', 'رتبه']) ?? 0);

            if (! $query && ! $page) {
                continue;
            }

            \App\Models\GscMetric::create([
                'property_id' => $property->id,
                'date' => $date,
                'query' => $query ? mb_substr($query, 0, 190) : null,
                'page' => $page ? mb_substr($page, 0, 2048) : null,
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $ctr,
                'position' => $position,
            ]);

            if ($query) {
                $keyword = \App\Models\Keyword::where('project_id', $project->id)
                    ->where('keyword', mb_substr($query, 0, 190))->first();

                if ($keyword) {
                    \App\Models\RankSnapshot::updateOrCreate(
                        ['keyword_id' => $keyword->id, 'date' => $date],
                        [
                            'organization_id' => $project->organization_id,
                            'project_id' => $project->id,
                            'position' => (int) round($position),
                            'url' => $page ? mb_substr($page, 0, 2048) : null,
                            'impressions' => $impressions,
                            'clicks' => $clicks,
                        ],
                    );
                }
            }

            $count++;
        }

        fclose($handle);
        $property->update(['last_synced_at' => now()]);

        return ApiResponse::ok(['imported' => $count, 'date' => $date]);
    }

    public function gscStatus(Request $request, Project $project)
    {
        return ApiResponse::ok($this->gsc->status($project));
    }

    public function gscConnect(Request $request, Project $project)
    {
        $data = $request->validate([
            'property' => ['required', 'string', 'max:255'],
            'access_token' => ['required', 'string'],
            'refresh_token' => ['required', 'string'],
            'expires_in' => ['nullable', 'integer'],
        ]);

        $property = $this->gsc->connect($project, $data['property'], $data);
        $property->update(['access_token' => $data['access_token'], 'refresh_token' => $data['refresh_token']]);

        return ApiResponse::created($this->gsc->status($project));
    }

    public function gscSync(Request $request, Project $project, GscProperty $property)
    {
        if ($property->project_id !== $project->id) {
            return ApiResponse::error('اتصال پیدا نشد.', 'not_found', 404);
        }

        try {
            $result = $this->gsc->sync($property);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'gsc_failed', 422);
        }

        return ApiResponse::ok($result);
    }

    private function findingPayload(SeoFinding $finding): array
    {
        return [
            'id' => $finding->id,
            'category' => $finding->category,
            'severity' => $finding->severity,
            'title' => $finding->title,
            'page' => $finding->page,
            'evidence' => $finding->evidence,
            'recommendation' => $finding->recommendation,
            'impact' => $finding->impact,
            'effort' => $finding->effort,
            'status' => $finding->status,
            'fix_type' => $finding->fix_type,
            'created_at' => $finding->created_at,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function proposedChanges(SeoFinding $finding): array
    {
        $baseTitle = $finding->page ? basename(parse_url($finding->page, PHP_URL_PATH) ?: '') : '';
        $baseTitle = $baseTitle && $baseTitle !== '/' ? str_replace(['-', '_'], ' ', $baseTitle) : 'صفحهٔ اصلی';

        return match ($finding->fix_type) {
            'title' => ['title' => mb_substr($baseTitle.' | راهنمای کامل', 0, 60)],
            'meta_description' => ['meta_description' => mb_substr('راهنمای کامل '.$baseTitle.' با نکات کاربردی، پاسخ به پرسش‌های رایج و مسیر اجرایی روشن.', 0, 155)],
            'h1' => ['h1' => mb_substr($baseTitle, 0, 70)],
            'image_alt' => ['images_alt' => 'تصویر مرتبط با '.$baseTitle],
            'canonical' => ['canonical' => $finding->page],
            'viewport' => ['viewport' => 'width=device-width, initial-scale=1'],
            'lang' => ['lang' => 'fa'],
            'robots_meta' => ['robots' => 'index,follow'],
            default => [],
        };
    }
}
