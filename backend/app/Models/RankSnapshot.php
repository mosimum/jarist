<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankSnapshot extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'keyword_id', 'date', 'position', 'url', 'impressions', 'clicks'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'position' => 'integer',
            'impressions' => 'integer',
            'clicks' => 'integer',
        ];
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }
}
