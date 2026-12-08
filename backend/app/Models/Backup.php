<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class Backup extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'backups';

    protected $fillable = ['organization_id', 'site_id', 'status', 'disk_path', 'size_bytes', 'checksum', 'completed_at'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
}
