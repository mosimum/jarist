<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CoreWebVital;
use App\Models\MonitorEvent;
use App\Models\ProductSeo;
use App\Models\Project;
use App\Models\SeoFinding;
use App\Models\SiteCheck;
use App\Modules\Optimize\Services\OptimizeService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class OptimizeController extends Controller
{
    public function __construct(private readonly OptimizeService $optimize) {}

    public function overview(Request $request, Project $project)
    {
        $site = $project->mainSite();
        $latest = SiteCheck::where('project_id', $project->id)->latest()->first();

        return ApiResponse::ok([
            'site' => $site ? [
                'id' => $site->id,
                'name' => $site->name,
                'url' => $site->url,
                'health_score' => $site->health_score,
                'status' => $site->status,
            ] : null,
            'latest_check' => $latest ? [
                'id' => $latest->id,
                'type' => $latest->type,
                'status' => $latest->status,
                'score' => $latest->score,
                'issues_count' => count($latest->issues ?? []),
                'checked_at' => $latest->checked_at,
            ] : null,
            'checks_count' => SiteCheck::where('project_id', $project->id)->count(),
            'open_findings' => SeoFinding::where('project_id', $project->id)->where('status', 'open')->count(),
            'products' => ProductSeo::where('project_id', $project->id)->count(),
            'vitals' => CoreWebVital::whereHas('site', fn ($q) => $q->where('project_id', $project->id))->latest()->first(),
            'monitor_events' => MonitorEvent::where('project_id', $project->id)->latest()->limit(10)->get(),
        ]);
    }

    public function audit(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('ابتدا سایت پروژه را متصل کنید.', 'site_required', 422);
        }

        try {
            $check = $this->optimize->runTechnicalCheck($project, $site);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'audit_failed', 422);
        }

        return ApiResponse::created([
            'check' => $check,
            'report' => $this->optimize->reportText($check),
        ]);
    }

    public function checks(Request $request, Project $project)
    {
        $checks = SiteCheck::where('project_id', $project->id)->latest()->paginate(20);

        return ApiResponse::paginated($checks);
    }

    public function issues(Request $request, Project $project)
    {
        $latest = SiteCheck::where('project_id', $project->id)->latest()->first();

        return ApiResponse::ok([
            'check_id' => $latest?->id,
            'score' => $latest?->score,
            'issues' => $latest?->issues ?? [],
        ]);
    }

    public function products(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('ابتدا سایت پروژه را متصل کنید.', 'site_required', 422);
        }

        return ApiResponse::ok($this->optimize->scanProducts($project, $site));
    }

    public function fixProduct(Request $request, Project $project, ProductSeo $product)
    {
        if ($product->project_id !== $project->id) {
            return ApiResponse::error('محصول پیدا نشد.', 'not_found', 404);
        }

        $changes = [];
        if (blank($product->meta_title)) {
            $changes['meta_title'] = mb_substr($product->name.' | '.$project->name, 0, 60);
        }
        if (blank($product->meta_description)) {
            $changes['meta_description'] = mb_substr('خرید '.$product->name.' با قیمت شفاف، ارسال سریع و پشتیبانی واقعی از '.$project->name.'.', 0, 155);
        }
        if ($product->images_missing_alt > 0) {
            $changes['images_alt'] = mb_substr($product->name, 0, 120);
        }

        if ($changes === []) {
            return ApiResponse::error('برای این محصول اصلاحی لازم نیست.', 'nothing_to_fix', 422);
        }

        $approval = \App\Models\Approval::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'requested_by' => $request->user()->id,
            'workspace' => 'optimize',
            'title' => 'اصلاح محصول: '.$product->name,
            'description' => 'بهینه‌سازی عنوان، متا و alt محصول',
            'reason' => 'بهبود نمایش محصول در نتایج جست‌وجو',
            'risk' => 'low',
            'credits' => 2,
            'permissions' => ['wordpress.update_page'],
            'rollback_available' => true,
            'status' => 'pending',
            'evidence' => implode('، ', $product->issues ?? []),
            'payload' => ['action' => 'product_fix', 'product_id' => $product->id, 'changes' => $changes],
            'expires_at' => now()->addDays(7),
        ]);

        return ApiResponse::created(['approval_id' => $approval->id, 'changes' => $changes]);
    }

    public function pagespeed(Request $request, Project $project)
    {
        $site = $project->mainSite();

        if (! $site) {
            return ApiResponse::error('ابتدا سایت پروژه را متصل کنید.', 'site_required', 422);
        }

        $data = $request->validate([
            'url' => ['nullable', 'url'],
            'strategy' => ['nullable', 'in:mobile,desktop'],
        ]);

        try {
            $result = app(\App\Modules\Optimize\Services\PageSpeedService::class)->measure(
                $site,
                $data['url'] ?? null,
                $data['strategy'] ?? 'mobile',
            );
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'pagespeed_failed', 422);
        }

        return ApiResponse::ok($result);
    }

    public function monitor(Request $request, Project $project)
    {
        $events = MonitorEvent::where('project_id', $project->id)->latest('occurred_at')->paginate(30);

        return ApiResponse::paginated($events);
    }
}
