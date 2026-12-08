<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Support\Facades\Crypt;

class Setting extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['group', 'key', 'value', 'is_encrypted', 'is_public'];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('group', $group)->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        if ($setting->is_encrypted) {
            try {
                return Crypt::decryptString((string) $setting->value);
            } catch (\Throwable) {
                return $default;
            }
        }

        $decoded = json_decode((string) $setting->value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $setting->value;
    }

    public static function setValue(string $group, string $key, mixed $value, bool $encrypted = false): self
    {
        return static::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => $encrypted ? Crypt::encryptString((string) $value) : json_encode($value, JSON_UNESCAPED_UNICODE),
                'is_encrypted' => $encrypted,
            ],
        );
    }
}
