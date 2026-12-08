<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'user_id', 'role'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
