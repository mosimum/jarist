<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GscMetric extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['property_id', 'date', 'query', 'page', 'device', 'country', 'clicks', 'impressions', 'ctr', 'position'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'clicks' => 'integer',
            'impressions' => 'integer',
            'ctr' => 'float',
            'position' => 'float',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(GscProperty::class, 'property_id');
    }
}
