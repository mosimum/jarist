<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class Competitor extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'domain', 'name', 'authority', 'shared_keywords', 'meta'];

    protected function casts(): array
    {
        return [
            'authority' => 'integer',
            'shared_keywords' => 'integer',
            'meta' => 'array',
        ];
    }
}
