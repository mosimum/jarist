<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunStep extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'run_id', 'position', 'title', 'detail', 'status', 'duration_ms',
        'cost_credits', 'meta', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array', 'position' => 'integer', 'duration_ms' => 'integer',
            'cost_credits' => 'integer', 'started_at' => 'datetime', 'finished_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }
}
