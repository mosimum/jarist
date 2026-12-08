<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndexNowSubmission extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'indexnow_submissions';

    protected $fillable = ['site_id', 'urls', 'status', 'response_status', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'urls' => 'array',
            'response_status' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
