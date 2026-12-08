<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class MediaAsset extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'media_assets';

    protected $fillable = ['organization_id', 'project_id', 'type', 'title', 'disk_path', 'mime', 'size_bytes', 'width', 'height', 'duration_seconds', 'hash', 'tags', 'created_by'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_seconds' => 'integer',
            'tags' => 'array',
        ];
    }
}
