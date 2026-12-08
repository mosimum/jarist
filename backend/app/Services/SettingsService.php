<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    public const GROUP = 'integrations';

    public function get(string $key, mixed $default = null): mixed
    {
        $value = Setting::getValue(self::GROUP, $key);

        return $value ?? $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function set(string $key, mixed $value, bool $encrypted = false): void
    {
        Setting::setValue(self::GROUP, $key, $value, $encrypted);
    }

    public function forget(string $key): void
    {
        Setting::query()->where('group', self::GROUP)->where('key', $key)->delete();
    }
}
