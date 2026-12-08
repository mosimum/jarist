<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class AgentMemory extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = ['organization_id', 'project_id', 'scope', 'key', 'content', 'embedding', 'meta'];

    protected function casts(): array
    {
        return ['embedding' => 'array', 'meta' => 'array'];
    }
}
