<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class ContentRefresh extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['content_item_id', 'status', 'reason', 'before', 'after'];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }
}
