<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    public $timestamps = false;

    protected $fillable = [
        'organization_id', 'project_id', 'actor_id', 'actor_type', 'action',
        'subject_type', 'subject_id', 'before', 'after', 'meta', 'ip',
        'user_agent', 'request_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(string $action, array $data = []): self
    {
        $request = request();

        return static::create(array_merge([
            'organization_id' => $data['organization_id'] ?? $request?->attributes->get('organization_id'),
            'project_id' => $data['project_id'] ?? $request?->attributes->get('project')?->id,
            'actor_id' => $data['actor_id'] ?? $request?->user()?->id,
            'actor_type' => $data['actor_type'] ?? 'user',
            'action' => $action,
            'subject_type' => $data['subject_type'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'before' => $data['before'] ?? null,
            'after' => $data['after'] ?? null,
            'meta' => $data['meta'] ?? null,
            'ip' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255),
            'request_id' => $request?->attributes->get('request_id'),
            'created_at' => now(),
        ]));
    }
}
