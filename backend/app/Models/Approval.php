<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'run_id', 'requested_by', 'decided_by',
        'workspace', 'title', 'description', 'reason', 'risk', 'credits',
        'permissions', 'rollback_available', 'status', 'evidence', 'payload',
        'review_note', 'decided_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'permissions' => 'array', 'payload' => 'array',
            'credits' => 'integer', 'rollback_available' => 'boolean',
            'decided_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
