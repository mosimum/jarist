<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class BrandKit extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'brand_kits';

    protected $fillable = [
        'organization_id', 'project_id', 'name', 'status', 'tagline', 'positioning',
        'voice', 'palette', 'typography', 'logo_variants', 'audience', 'values',
        'guidelines', 'version', 'profile', 'completeness', 'sources', 'approved_by', 'approved_at', 'selected_logo_asset_id', 'mockup_path', 'print_pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'palette' => 'array',
            'typography' => 'array',
            'logo_variants' => 'array',
            'audience' => 'array',
            'values' => 'array',
            'guidelines' => 'array',
            'profile' => 'array',
            'sources' => 'array',
            'completeness' => 'integer',
            'version' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function organization(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
