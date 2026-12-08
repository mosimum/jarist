<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id', 'organization_id', 'type', 'title', 'body', 'action_url', 'meta', 'read_at',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array', 'read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
