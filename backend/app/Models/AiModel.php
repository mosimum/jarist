<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiModel extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'provider_id', 'model_key', 'name', 'capabilities', 'context_window',
        'max_output_tokens', 'input_price', 'output_price', 'is_free', 'is_active',
        'sort', 'meta', 'test_status', 'test_message', 'last_tested_at',
    ];

    protected function casts(): array
    {
        return [
            'capabilities' => 'array',
            'meta' => 'array',
            'is_free' => 'boolean',
            'is_active' => 'boolean',
            'input_price' => 'float',
            'output_price' => 'float',
            'last_tested_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(AiRoutingRule::class, 'model_id');
    }

    public function supports(string $capability): bool
    {
        return in_array($capability, $this->capabilities ?? ['text'], true);
    }

    public function label(): string
    {
        return $this->name.' · '.$this->model_key;
    }
}
