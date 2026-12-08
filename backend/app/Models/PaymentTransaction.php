<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'invoice_id', 'gateway', 'authority', 'amount_toman',
        'status', 'ref_id', 'card_pan', 'fee_toman', 'raw', 'meta', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_toman' => 'integer',
            'fee_toman' => 'integer',
            'raw' => 'encrypted',
            'meta' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
