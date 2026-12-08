<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class WebPage extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'web_pages';

    protected $fillable = ['web_project_id', 'title', 'slug', 'status', 'content', 'blocks', 'meta'];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'meta' => 'array',
        ];
    }
}
