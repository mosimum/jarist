<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;

class BrandLogoCandidate extends Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'discovery_id', 'brand_kit_id', 'asset_id', 'prompt', 'style',
        'status', 'feedback', 'batch', 'credit_cost',
    ];

    protected function casts(): array
    {
        return ['batch' => 'integer', 'credit_cost' => 'integer'];
    }
}
