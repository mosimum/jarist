<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CareAction extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'care_actions';

    protected $fillable = ['organization_id', 'incident_id', 'project_id', 'type', 'status', 'payload', 'result', 'error', 'executed_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'result' => 'array',
            'executed_at' => 'datetime',
        ];
    }
}
