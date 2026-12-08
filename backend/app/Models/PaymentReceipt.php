<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'invoice_id', 'user_id', 'file_path', 'file_hash',
        'claimed_amount_toman', 'reference', 'status', 'reviewed_by',
        'review_note', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['claimed_amount_toman' => 'integer', 'reviewed_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
