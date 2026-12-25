<?php

namespace App\Domains\Identity;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

class AuditWriter
{
    /** @param array<string, mixed> $metadata */
    public function record(User $actor, string $action, Model $subject, array $metadata = [], ?string $reason = null): void
    {
        $correlationId = Context::get('correlation_id');

        AuditLog::query()->create([
            'outlet_id' => $actor->outlet_id,
            'actor_user_id' => $actor->getKey(),
            'actor_type' => 'STAFF',
            'action' => $action,
            'subject_type' => $subject->getTable(),
            'subject_id' => $subject->getKey(),
            'reason' => $reason,
            'metadata' => $metadata,
            'correlation_id' => is_string($correlationId) ? $correlationId : (string) Str::uuid(),
        ]);
    }
}
