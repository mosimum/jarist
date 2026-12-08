<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class PaymentCard extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'label', 'number', 'holder_name', 'bank_name', 'sheba',
        'is_default', 'is_active', 'sort',
    ];

    protected $hidden = ['number'];

    protected function casts(): array
    {
        return [
            'number' => 'encrypted',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function booted(): void
    {
        static::saving(function (self $card) {
            if ($card->is_default) {
                static::where('id', '!=', $card->id)->update(['is_default' => false]);
            }
        });
    }

    public static function defaultCard(): ?self
    {
        return static::query()->where('is_active', true)
            ->orderByDesc('is_default')->orderBy('sort')->first();
    }

    public function maskedNumber(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->number);

        return strlen($digits) >= 8
            ? substr($digits, 0, 4).'-****-****-'.substr($digits, -4)
            : (string) $this->number;
    }

    public function fullNumber(): string
    {
        return (string) $this->number;
    }
}
