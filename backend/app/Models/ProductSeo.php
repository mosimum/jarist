<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class ProductSeo extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'product_seo';

    protected $fillable = [
        'organization_id', 'project_id', 'site_id', 'external_id', 'name', 'url',
        'sku', 'meta_title', 'meta_description', 'images_count', 'images_missing_alt',
        'score', 'issues',
    ];

    protected function casts(): array
    {
        return [
            'images_count' => 'integer',
            'images_missing_alt' => 'integer',
            'score' => 'integer',
            'issues' => 'array',
        ];
    }
}
