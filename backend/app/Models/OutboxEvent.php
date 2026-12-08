<?php

namespace App\Models;

use App\Models\Concerns\HasUlidPrimary;

class OutboxEvent extends \Illuminate\Database\Eloquent\Model
{
    use HasUlidPrimary;

    protected $fillable = [
        'event', 'aggregate_type', 'aggregate_id', 'payload', 'status',
        'attempts', 'available_at', 'processed_at', 'last_error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'available_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public static function record(string $event, array $payload, ?string $aggregateType = null, ?string $aggregateId = null): self
    {
        return static::create([
            'event' => $event,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'payload' => $payload,
            'available_at' => now(),
        ]);
    }
}
