<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogService
{
    public function record(User $actor, string $action, array $data = []): AuditLog
    {
        return AuditLog::record($action, array_merge([
            'actor_id' => $actor->id,
            'actor_type' => $actor->isAdmin() ? 'admin' : 'user',
        ], $data));
    }
}
