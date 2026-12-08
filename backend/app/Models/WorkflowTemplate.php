<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class WorkflowTemplate extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'workflow_templates';

    protected $fillable = ['key', 'name', 'category', 'description', 'definition', 'is_active'];

    protected function casts(): array
    {
        return [
            'definition' => 'array',
            'is_active' => 'integer',
        ];
    }
}
