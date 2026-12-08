<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class ModelUsage extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'model_usage';

    protected $fillable = [
        'organization_id', 'run_id', 'provider', 'model', 'purpose',
        'input_tokens', 'output_tokens', 'cost_toman', 'latency_ms', 'status',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer', 'output_tokens' => 'integer',
            'cost_toman' => 'integer', 'latency_ms' => 'integer',
        ];
    }
}
