<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProvider extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'key', 'name', 'driver', 'base_url', 'api_key', 'headers', 'is_active',
        'sort', 'meta', 'test_status', 'test_message', 'last_tested_at',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'headers' => 'array',
            'meta' => 'array',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public function models(): HasMany
    {
        return $this->hasMany(AiModel::class, 'provider_id');
    }

    public function isConfigured(): bool
    {
        return $this->is_active && filled($this->api_key) && filled($this->base_url);
    }
}
