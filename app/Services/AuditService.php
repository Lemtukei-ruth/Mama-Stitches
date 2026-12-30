<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditService
{
    public function record(
        string $action,
        ?Model $entity = null,
        ?array $before = null,
        ?array $after = null,
        ?array $metadata = null,
        ?User $actor = null
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $request = request();

        return AuditLog::query()->create([
            'actor_id' => $resolvedActor instanceof User ? $resolvedActor->getKey() : null,
            'action' => $action,
            'entity_type' => $entity ? $entity->getMorphClass() : null,
            'entity_id' => $entity ? $entity->getKey() : null,
            'before_state' => $before,
            'after_state' => $after,
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit($request->userAgent(), 500, '') : null,
            'created_at' => now(),
        ]);
    }
}
