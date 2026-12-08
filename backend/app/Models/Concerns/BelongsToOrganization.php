<?php

namespace App\Models\Concerns;

use App\Models\Organization;

trait BelongsToOrganization
{
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeForOrganization($query, string $organizationId)
    {
        return $query->where($this->getTable().'.organization_id', $organizationId);
    }
}
