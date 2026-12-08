<?php

namespace App\Jobs;

use App\Models\AgentRun;
use App\Services\AgentRunService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessAgentRun implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(public string $runId) {}

    public function handle(AgentRunService $service): void
    {
        $run = AgentRun::find($this->runId);

        if (! $run || $run->status === \App\Enums\RunStatus::Completed) {
            return;
        }

        $service->process($run);
    }
}
