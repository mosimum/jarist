<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class SeoAudit extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'run_id', 'status', 'score', 'pages_crawled', 'issues_found', 'summary', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'pages_crawled' => 'integer',
            'issues_found' => 'integer',
            'summary' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
