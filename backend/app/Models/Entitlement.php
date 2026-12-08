<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class Entitlement extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'feature', 'value', 'limit_value', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'limit_value' => 'integer'];
    }
}
