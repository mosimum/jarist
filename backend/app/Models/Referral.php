<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class Referral extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['referrer_id', 'referred_id', 'code', 'status', 'reward_credits'];

    protected function casts(): array
    {
        return ['reward_credits' => 'integer'];
    }
}
