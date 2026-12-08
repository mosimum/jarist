<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class SeoFinding extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'audit_id', 'page_id', 'category', 'severity', 'title', 'page', 'evidence', 'recommendation', 'impact', 'effort', 'status', 'fix_type', 'fix_payload'];

    protected function casts(): array
    {
        return [
            'impact' => 'integer',
            'effort' => 'integer',
            'fix_payload' => 'array',
        ];
    }
}
