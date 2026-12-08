<?php

namespace App\Modules\Care\Services;

use App\Services\WordPressConnectorService;

use App\Models\Backup;
use App\Models\CareCheck;
use App\Models\CareIncident;
use App\Models\MonitorEvent;
use App\Models\Project;
use App\Models\Site;

class CareService
{
    public function __construct(
        private readonly SiteHealthService $health,
        private readonly WordPressConnectorService $wordpress,
    ) {}

    public function runBackup(Project $project, Site $site, ?\App\Models\User $user = null): \App\Models\Backup
    {
        $backup = \App\Models\Backup::create([
            'organization_id' => $project->organization_id,
            'site_id' => $site->id,
            'status' => 'running',
        ]);

        try {
            $result = $this->wordpress->backup($site);

            $file = null;
            if (! empty($result['url'])) {
                $response = \Illuminate\Support\Facades\Http::timeout(120)->get($result['url']);
                if ($response->successful()) {
                    $path = 'backups/'.$project->organization_id.'/'.$site->id.'/'.basename((string) $result['file']);
                    \Illuminate\Support\Facades\Storage::disk('local')->put($path, $response->body());
                    $file = $path;
                }
            }

            $backup->update([
                'status' => 'completed',
                'disk_path' => $file,
                'size_bytes' => (int) ($result['size'] ?? 0),
                'checksum' => $result['sha256'] ?? null,
                'completed_at' => now(),
            ]);

            \App\Models\AuditLog::record('care.backup_created', [
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'subject_type' => 'backup',
                'subject_id' => $backup->id,
                'actor_id' => $user?->id,
            ]);
        } catch (\Throwable $e) {
            $backup->update(['status' => 'failed']);
            throw $e;
        }

        return $backup->fresh();
    }

    public function runChecks(Project $project, Site $site): array
    {
        $uptime = $this->health->uptime($site);
        $ssl = $this->health->ssl($site);
        $probe = $this->health->probe($site);

        $securityIssues = [];
        $headers = $probe['headers'];

        foreach (['x-content-type-options' => 'هدر امنیتی X-Content-Type-Options', 'x-frame-options' => 'هدر X-Frame-Options', 'strict-transport-security' => 'هدر HSTS'] as $header => $label) {
            if (! isset($headers[$header])) {
                $securityIssues[] = $label.' تنظیم نشده است.';
            }
        }

        $backup = Backup::where('site_id', $site->id)->latest('created_at')->first();

        $updatesStatus = ['status' => 'unknown', 'message' => 'اطلاعات آپدیت در دسترس نیست.'];
        if ($this->wordpress->isConnected($site)) {
            try {
                $updates = $this->wordpress->updates($site);
                $pending = (int) ($updates['plugin_updates'] ?? 0) + (int) ($updates['theme_updates'] ?? 0) + (! empty($updates['core_update_available']) ? 1 : 0);
                $updatesStatus = $pending > 0
                    ? ['status' => 'warning', 'message' => $pending.' آپدیت در انتظار است (هسته/افزونه/قالب).', 'pending' => $pending]
                    : ['status' => 'ok', 'message' => 'همهٔ افزونه‌ها و هسته به‌روز هستند.'];
            } catch (\Throwable $e) {
                $updatesStatus = ['status' => 'warning', 'message' => 'بررسی آپدیت ناموفق بود: '.$e->getMessage()];
            }
        }

        $checks = [
            ['type' => 'uptime', 'status' => $uptime['status'], 'message' => $uptime['message'], 'details' => $uptime],
            ['type' => 'ssl', 'status' => $ssl['status'], 'message' => $ssl['message'], 'details' => $ssl],
            ['type' => 'security', 'status' => $securityIssues === [] ? 'ok' : 'warning', 'message' => $securityIssues === [] ? 'هدرهای امنیتی مناسب است.' : implode(' ', $securityIssues), 'details' => ['issues' => $securityIssues]],
            ['type' => 'backup', 'status' => $backup ? 'ok' : 'warning', 'message' => $backup ? 'آخرین بکاپ: '.$backup->created_at?->format('Y/m/d H:i') : 'هنوز بکاپی ثبت نشده است.', 'details' => ['last_backup' => $backup?->created_at]],
            ['type' => 'updates', 'status' => $updatesStatus['status'], 'message' => $updatesStatus['message'], 'details' => $updatesStatus],
            ['type' => 'performance', 'status' => $probe['latency_ms'] < 2000 ? 'ok' : 'warning', 'message' => 'زمان پاسخ: '.$probe['latency_ms'].' میلی‌ثانیه', 'details' => ['latency_ms' => $probe['latency_ms']]],
        ];

        $incidents = 0;
        $lines = ['# گزارش سلامت سایت', '', 'سایت: '.$site->url, ''];

        foreach ($checks as $row) {
            CareCheck::create([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'site_id' => $site->id,
                'type' => $row['type'],
                'status' => $row['status'],
                'message' => $row['message'],
                'details' => $row['details'],
                'checked_at' => now(),
            ]);

            $lines[] = '- '.$row['type'].': '.$row['message'];

            if ($row['status'] === 'critical') {
                $incidents++;
                $this->openIncident($project, $site, $row);
            }
        }

        MonitorEvent::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'workspace' => 'care',
            'type' => 'health_check',
            'severity' => $incidents > 0 ? 'critical' : 'info',
            'title' => 'پایش سلامت انجام شد',
            'detail' => $incidents.' رخداد بحرانی',
            'occurred_at' => now(),
        ]);

        return [
            'incidents' => $incidents,
            'checks' => $checks,
            'summary' => "پایش سلامت «{$project->name}» انجام شد. ".($incidents > 0 ? "{$incidents} رخداد بحرانی نیاز به اقدام دارد." : 'همهٔ سرویس‌های اصلی سالم هستند.'),
            'text' => implode("\n", $lines),
        ];
    }

    private function openIncident(Project $project, Site $site, array $row): CareIncident
    {
        $existing = CareIncident::where('site_id', $site->id)
            ->where('status', '!=', 'resolved')
            ->where('title', 'like', '%'.$row['type'].'%')
            ->first();

        if ($existing) {
            return $existing;
        }

        return CareIncident::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'site_id' => $site->id,
            'title' => 'مشکل '.$row['type'].' در '.$site->name,
            'severity' => 'critical',
            'status' => 'open',
            'diagnosis' => $row['message'],
            'evidence' => [$row['message']],
            'action' => 'بررسی اتصال، تنظیمات سرور و تلاش مجدد',
            'risk' => 'low',
            'detected_at' => now(),
        ]);
    }
}
