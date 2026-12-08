<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentThread extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'organization_id', 'project_id', 'user_id', 'workspace', 'mode',
        'title', 'pinned', 'archived', 'meta', 'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean', 'archived' => 'boolean', 'meta' => 'array',
            'last_message_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AgentMessage::class, 'thread_id')->orderBy('created_at');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AgentRun::class, 'thread_id');
    }

    public function latestMessage(): ?AgentMessage
    {
        return $this->messages()->latest('created_at')->first();
    }
}
