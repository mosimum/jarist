<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class OtpCode extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['phone', 'purpose', 'code_hash', 'attempts', 'ip', 'expires_at', 'used_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime', 'attempts' => 'integer'];
    }
}
