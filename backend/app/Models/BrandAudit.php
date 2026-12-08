<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;

class BrandAudit extends Model
{
    use HasUlidPrimary;

    protected $fillable = ['brand_kit_id', 'score', 'issues', 'meta'];

    protected function casts(): array
    {
        return [
            'issues' => 'array',
            'meta' => 'array',
            'score' => 'integer',
        ];
    }
}
