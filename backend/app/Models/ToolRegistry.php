<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class ToolRegistry extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $table = 'tool_registry';

    protected $fillable = [
        'key', 'workspace', 'name', 'description', 'permission', 'risk',
        'requires_approval', 'supports_rollback', 'estimated_credits', 'schema', 'enabled',
    ];

    protected function casts(): array
    {
        return [
            'requires_approval' => 'boolean', 'supports_rollback' => 'boolean',
            'schema' => 'array', 'enabled' => 'boolean', 'estimated_credits' => 'integer',
        ];
    }

    public static function forWorkspace(string $workspace)
    {
        return static::query()->where('workspace', $workspace)->where('enabled', true)->get();
    }
}
