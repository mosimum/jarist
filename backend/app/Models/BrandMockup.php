<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;

class BrandMockup extends Model
{
    use HasUlidPrimary;

    protected $fillable = ['name', 'base_path', 'logo_box', 'meta', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['logo_box' => 'array', 'meta' => 'array', 'is_active' => 'boolean'];
    }
}
