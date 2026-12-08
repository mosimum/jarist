<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;

class BrandKitVersion extends Model
{
    use HasUlidPrimary;

    protected $fillable = ['brand_kit_id', 'version', 'snapshot', 'reason', 'created_by'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'version' => 'integer',
        ];
    }
}
