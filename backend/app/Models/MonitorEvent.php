<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class MonitorEvent extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'workspace', 'type', 'severity', 'title', 'detail', 'meta', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
