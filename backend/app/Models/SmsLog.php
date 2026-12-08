<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class SmsLog extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'phone', 'template', 'message', 'provider', 'status',
        'provider_message_id', 'error',
    ];
}
