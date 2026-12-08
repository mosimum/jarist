<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebProject extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'name', 'status', 'brief', 'sitemap',
        'style_options', 'staging_url', 'published_url',
    ];

    protected function casts(): array
    {
        return ['sitemap' => 'array', 'style_options' => 'array'];
    }

    public function pages(): HasMany
    {
        return $this->hasMany(WebPage::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
