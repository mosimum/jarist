<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'name', 'objective', 'status', 'budget_toman',
        'channels', 'audience', 'starts_on', 'ends_on', 'plan',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array', 'audience' => 'array', 'plan' => 'array',
            'budget_toman' => 'integer',
            'starts_on' => 'date', 'ends_on' => 'date',
        ];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(CampaignAsset::class);
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(CampaignMetric::class);
    }
}
