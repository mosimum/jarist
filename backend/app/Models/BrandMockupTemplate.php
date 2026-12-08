<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class BrandMockupTemplate extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'brand_mockup_templates';

    protected $fillable = [
        'name',
        'type',
        'base_path',
        'corners',
        'blend_mode',
        'opacity',
        'is_active',
        'sort',
        'source_url',
        'license',
    ];

    protected function casts(): array
    {
        return [
            'corners' => 'array',
            'is_active' => 'boolean',
            'opacity' => 'integer',
            'sort' => 'integer',
        ];
    }
}
