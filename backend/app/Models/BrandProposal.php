<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandProposal extends Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'discovery_id', 'project_id', 'brand_kit_id', 'element', 'options',
        'recommended_key', 'reason', 'status', 'selected_value', 'decided_by',
        'decided_at', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'selected_value' => 'array',
            'meta' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function discovery(): BelongsTo
    {
        return $this->belongsTo(BrandDiscovery::class, 'discovery_id');
    }
}
