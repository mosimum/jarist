<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CareIncident extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'care_incidents';

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'title', 'severity', 'status', 'diagnosis', 'evidence', 'action', 'risk', 'rollback_available', 'approval_id', 'detected_at', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'evidence' => 'array',
            'rollback_available' => 'integer',
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}
