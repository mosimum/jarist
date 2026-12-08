<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class MediaJob extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'media_jobs';

    protected $fillable = ['organization_id', 'project_id', 'run_id', 'type', 'status', 'prompt', 'params', 'asset_id', 'error', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
