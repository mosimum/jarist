<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['invoice_id', 'title', 'quantity', 'unit_price_toman', 'total_toman', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'quantity' => 'integer', 'unit_price_toman' => 'integer', 'total_toman' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
