<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CoreWebVital extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['site_id', 'url', 'strategy', 'lcp', 'cls', 'inp', 'fcp', 'ttfb', 'performance_score', 'raw', 'measured_at'];

    protected function casts(): array
    {
        return [
            'performance_score' => 'integer',
            'raw' => 'array',
            'measured_at' => 'datetime',
        ];
    }
}
