<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CreditReservation extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'status', 'amount', 'idempotency_key', 'reason',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
