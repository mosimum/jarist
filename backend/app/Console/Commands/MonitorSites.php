<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\Site;
use App\Modules\Care\Services\CareService;
use App\Modules\Care\Services\SiteHealthService;
use Illuminate\Console\Command;

class MonitorSites extends Command
{
    protected $signature = 'care:monitor';

    protected $description = 'Run uptime and health checks for connected sites';

    public function handle(CareService $care, SiteHealthService $health): int
    {
        $sites = Site::whereIn('status', ['connected', 'pending'])->with('project')->get();
        $checked = 0;

        foreach ($sites as $site) {
            $project = $site->project;

            if (! $project) {
                continue;
            }

            try {
                $probe = $health->probe($site);
                $site->update([
                    'health_score' => $probe['score'],
                    'last_checked_at' => now(),
                    'status' => $probe['reachable'] ? 'connected' : 'disconnected',
                ]);

                if (in_array($project->type, ['shop', 'business', 'clinic', 'agency'], true)) {
                    $care->runChecks($project, $site);
                }

                $checked++;
            } catch (\Throwable $e) {
                $this->warn("Failed {$site->url}: {$e->getMessage()}");
            }
        }

        $this->info("Checked {$checked} sites.");

        return self::SUCCESS;
    }
}
