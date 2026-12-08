<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class ContentCalendarEntry extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'content_calendar';

    protected $fillable = ['organization_id', 'project_id', 'content_item_id', 'title', 'channel', 'scheduled_for', 'status', 'meta'];

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'meta' => 'array',
        ];
    }
}
