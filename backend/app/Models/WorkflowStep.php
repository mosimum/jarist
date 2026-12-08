<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class WorkflowStep extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'workflow_steps';

    protected $fillable = ['run_id', 'position', 'type', 'name', 'status', 'config', 'result', 'error', 'duration_ms'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'config' => 'array',
            'result' => 'array',
            'duration_ms' => 'integer',
        ];
    }
}
