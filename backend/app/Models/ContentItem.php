<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentItem extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'keyword_id', 'run_id', 'title', 'slug', 'type',
        'status', 'brief', 'body', 'meta_title', 'meta_description', 'score', 'sources',
        'meta', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'meta' => 'array',
            'score' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }
}
