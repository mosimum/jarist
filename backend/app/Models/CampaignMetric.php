<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CampaignMetric extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'campaign_metrics';

    protected $fillable = ['campaign_id', 'date', 'channel', 'impressions', 'clicks', 'leads', 'conversions', 'spend_toman', 'revenue_toman'];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'impressions' => 'integer',
            'clicks' => 'integer',
            'leads' => 'integer',
            'conversions' => 'integer',
            'spend_toman' => 'integer',
            'revenue_toman' => 'integer',
        ];
    }
}
