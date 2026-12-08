<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class ServiceLog extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'service_logs';

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'workspace', 'service', 'status', 'duration_ms', 'meta', 'performed_at'];

    protected function casts(): array
    {
        return [
            'duration_ms' => 'integer',
            'meta' => 'array',
            'performed_at' => 'datetime',
        ];
    }
}
