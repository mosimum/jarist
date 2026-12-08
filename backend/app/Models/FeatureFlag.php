<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class FeatureFlag extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['key', 'name', 'description', 'enabled', 'rollout'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'rollout' => 'array'];
    }

    public static function enabled(string $key, bool $default = false): bool
    {
        return (bool) static::query()->where('key', $key)->value('enabled') ?? $default;
    }
}
