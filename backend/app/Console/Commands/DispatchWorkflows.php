<?php

namespace App\Console\Commands;

use App\Models\Workflow;
use App\Modules\Workflow\Services\WorkflowService;
use Illuminate\Console\Command;

class DispatchWorkflows extends Command
{
    protected $signature = 'workflows:dispatch';

    protected $description = 'Run scheduled workflows that are due';

    public function handle(WorkflowService $workflows): int
    {
        $due = Workflow::where('status', 'active')
            ->where('trigger_type', 'schedule')
            ->where(fn ($q) => $q->whereNull('next_run_at')->orWhere('next_run_at', '<=', now()))
            ->get();

        foreach ($due as $workflow) {
            try {
                $workflows->run($workflow, 'schedule');
                $this->info("Ran workflow {$workflow->id}");
            } catch (\Throwable $e) {
                $this->warn("Workflow {$workflow->id} failed: {$e->getMessage()}");
                $workflows->scheduleNext($workflow);
            }
        }

        return self::SUCCESS;
    }
}
