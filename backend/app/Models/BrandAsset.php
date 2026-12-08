<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;

class BrandAsset extends Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'brand_kit_id', 'media_asset_id',
        'type', 'title', 'url', 'extracted_text', 'analysis',
    ];

    protected function casts(): array
    {
        return ['analysis' => 'array'];
    }
}
