<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class WorkflowVersion extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'workflow_versions';

    protected $fillable = ['workflow_id', 'version', 'definition', 'created_by'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'definition' => 'array',
        ];
    }
}
