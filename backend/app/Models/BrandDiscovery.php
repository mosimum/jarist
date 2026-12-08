<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BrandDiscovery extends Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'mode', 'status', 'question_bank_version', 'stage', 'entity_type',
        'current_question', 'progress', 'answers_count', 'meta', 'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'progress' => 'integer',
            'answers_count' => 'integer',
            'last_activity_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(BrandAnswer::class, 'discovery_id');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(BrandProposal::class, 'discovery_id');
    }
}
