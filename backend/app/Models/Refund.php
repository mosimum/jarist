<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class Refund extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'invoice_id', 'payment_transaction_id', 'amount_toman',
        'status', 'reason', 'created_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return ['amount_toman' => 'integer', 'processed_at' => 'datetime'];
    }
}
