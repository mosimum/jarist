<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class SeoChange extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'site_id', 'fix_id', 'target', 'field', 'old_value', 'new_value', 'diff', 'status', 'reverted_at'];

    protected function casts(): array
    {
        return [
            'diff' => 'array',
            'reverted_at' => 'datetime',
        ];
    }
}
