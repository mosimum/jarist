<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

trait HasUlidPrimary
{
    public static function bootHasUlidPrimary(): void
    {
        static::creating(function ($model) {
            if (! $model->getKey()) {
                $model->{$model->getKeyName()} = (string) Str::ulid();
            }
        });
    }

    public function initializeHasUlidPrimary(): void
    {
        $this->keyType = 'string';
        $this->incrementing = false;
    }
}
