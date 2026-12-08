<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class CampaignAsset extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'campaign_assets';

    protected $fillable = ['campaign_id', 'type', 'title', 'content', 'media_asset_id', 'status'];

    protected function casts(): array
    {
        return [

        ];
    }
}
