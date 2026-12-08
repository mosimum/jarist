<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Model;

class BrandAnswer extends Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'discovery_id', 'question_key', 'chapter', 'value', 'source',
        'confidence', 'skipped', 'note',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'skipped' => 'boolean',
            'confidence' => 'integer',
        ];
    }
}
