<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class SiteCheck extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'run_id', 'type', 'status', 'score', 'results', 'issues', 'checked_at'];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'results' => 'array',
            'issues' => 'array',
            'checked_at' => 'datetime',
        ];
    }
}
