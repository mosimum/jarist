<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Site extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary, SoftDeletes;

    protected $fillable = [
        'organization_id', 'project_id', 'name', 'url', 'platform', 'status',
        'health_score', 'connector_key', 'connector_secret', 'meta',
        'last_checked_at', 'connected_at',
    ];

    protected $hidden = ['connector_secret'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'connector_secret' => 'encrypted',
            'last_checked_at' => 'datetime',
            'connected_at' => 'datetime',
            'health_score' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(CareCheck::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(SeoAudit::class);
    }

    public function baseUrl(): string
    {
        return rtrim($this->url, '/');
    }
}
