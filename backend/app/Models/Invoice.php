<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'number', 'title', 'amount_toman',
        'discount_toman', 'total_toman', 'status', 'source', 'payment_reference',
        'meta', 'due_at', 'paid_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_toman' => 'integer',
            'discount_toman' => 'integer',
            'total_toman' => 'integer',
            'meta' => 'array',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class);
    }

    public function isPayable(): bool
    {
        return $this->status === 'open' && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public static function nextNumber(): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', now()->year)->count() + 1;

        return sprintf('JR-%s-%05d', $year, $count);
    }
}
