<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditLedger extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    public $timestamps = false;

    protected $table = 'credit_ledger';

    protected $fillable = [
        'organization_id', 'project_id', 'type', 'amount', 'balance_after',
        'reason', 'reference_type', 'reference_id', 'created_by',
        'idempotency_key', 'meta', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
