<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workflow extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'template_id', 'name', 'description', 'scope',
        'status', 'trigger_type', 'trigger_config', 'current_version', 'last_run_at', 'next_run_at',
    ];

    protected function casts(): array
    {
        return [
            'trigger_config' => 'array',
            'current_version' => 'integer',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplate::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WorkflowVersion::class);
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(WorkflowVersion::class)->latestOfMany('version');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(WorkflowRun::class);
    }
}
