<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class KeywordCluster extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'name', 'intent', 'description', 'total_volume'];

    protected function casts(): array
    {
        return [
            'total_volume' => 'integer',
        ];
    }
}
