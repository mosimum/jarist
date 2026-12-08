<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class TicketMessage extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'ticket_messages';

    protected $fillable = ['ticket_id', 'user_id', 'role', 'body', 'attachments'];

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
        ];
    }
}
