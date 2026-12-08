<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolCall extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'run_id', 'step_id', 'tool_key', 'arguments', 'result', 'status',
        'risk', 'duration_ms', 'error',
    ];

    protected function casts(): array
    {
        return ['arguments' => 'array', 'result' => 'array', 'duration_ms' => 'integer'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }
}
