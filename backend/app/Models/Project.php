<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Project extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary, SoftDeletes;

    protected $fillable = [
        'organization_id', 'name', 'slug', 'type', 'description', 'industry',
        'audience', 'goals', 'brand', 'status', 'created_by', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'goals' => 'array',
            'brand' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    public static function booted(): void
    {
        static::creating(function (self $project) {
            if (! $project->slug) {
                $base = Str::slug($project->name) ?: 'project';
                $slug = $base;
                $i = 1;
                while (static::where('organization_id', $project->organization_id)->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.(++$i);
                }
                $project->slug = $slug;
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function threads(): HasMany
    {
        return $this->hasMany(AgentThread::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(SeoFinding::class);
    }

    public function mainSite(): ?Site
    {
        return $this->sites()->orderBy('created_at')->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')->whereNull('archived_at');
    }
}
