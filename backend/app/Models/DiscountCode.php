<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class DiscountCode extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'code', 'type', 'value', 'max_uses', 'used_count',
        'starts_at', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer', 'max_uses' => 'integer', 'used_count' => 'integer',
            'starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean',
        ];
    }
}
