<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class Keyword extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'cluster_id', 'keyword', 'intent', 'volume', 'difficulty', 'opportunity', 'cpc', 'source', 'position', 'status', 'meta'];

    protected function casts(): array
    {
        return [
            'volume' => 'integer',
            'difficulty' => 'integer',
            'opportunity' => 'integer',
            'position' => 'integer',
            'meta' => 'array',
        ];
    }
}
