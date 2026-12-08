<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoPage extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['audit_id', 'url', 'title', 'meta_description', 'status_code', 'score', 'word_count', 'h1_count', 'images_count', 'images_missing_alt', 'internal_links', 'external_links', 'headings', 'schema_types'];

    protected function casts(): array
    {
        return [
            'headings' => 'array',
            'schema_types' => 'array',
            'score' => 'integer',
            'status_code' => 'integer',
            'word_count' => 'integer',
            'h1_count' => 'integer',
            'images_count' => 'integer',
            'images_missing_alt' => 'integer',
            'internal_links' => 'integer',
            'external_links' => 'integer',
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(SeoAudit::class, 'audit_id');
    }
}
