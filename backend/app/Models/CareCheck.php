<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CareCheck extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'care_checks';

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'type', 'status', 'message', 'details', 'checked_at'];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'checked_at' => 'datetime',
        ];
    }
}
