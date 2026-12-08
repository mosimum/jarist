<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class UsageEvent extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    public $timestamps = false;

    protected $fillable = [
        'organization_id', 'project_id', 'category', 'reference_type',
        'reference_id', 'credits', 'meta', 'created_at',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array', 'credits' => 'integer', 'created_at' => 'datetime'];
    }
}
