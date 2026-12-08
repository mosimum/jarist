<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class SeoFix extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'finding_id', 'approval_id', 'type', 'before', 'after', 'status', 'error', 'applied_at'];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'applied_at' => 'datetime',
        ];
    }
}
