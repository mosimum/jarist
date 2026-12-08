<?php

namespace App\Models;

use App\Enums\RunStatus;
use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentRun extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'thread_id', 'user_id', 'workspace',
        'title', 'status', 'progress', 'estimated_credits', 'cost_credits',
        'idempotency_key', 'input', 'output', 'error', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'input' => 'array', 'output' => 'array',
            'progress' => 'integer', 'estimated_credits' => 'integer', 'cost_credits' => 'integer',
            'started_at' => 'datetime', 'finished_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(AgentThread::class, 'thread_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RunStep::class, 'run_id')->orderBy('position');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'run_id');
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(Artifact::class, 'run_id');
    }

    public function toolCalls(): HasMany
    {
        return $this->hasMany(ToolCall::class, 'run_id');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [RunStatus::Completed, RunStatus::Failed, RunStatus::Cancelled], true);
    }
}
