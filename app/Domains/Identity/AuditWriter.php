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
        $this->write($actor->outlet_id, $actor, 'STAFF', $action, $subject, $metadata, $reason);
    }

    /** @param array<string, mixed> $metadata */
    public function system(int $outletId, string $action, Model $subject, array $metadata = []): void
    {
        $this->write($outletId, null, 'SYSTEM', $action, $subject, $metadata, null);
    }

    /** @param array<string, mixed> $metadata */
    public function guest(int $outletId, string $action, Model $subject, array $metadata = []): void
    {
        $this->write($outletId, null, 'GUEST', $action, $subject, $metadata, null);
    }

    /** @param array<string, mixed> $metadata */
    private function write(?int $outletId, ?User $actor, string $actorType, string $action, Model $subject, array $metadata, ?string $reason): void
    {
        $correlationId = Context::get('correlation_id');

        AuditLog::query()->create([
            'outlet_id' => $outletId,
            'actor_user_id' => $actor?->getKey(),
            'actor_type' => $actorType,
            'action' => $action,
            'subject_type' => $subject->getTable(),
            'subject_id' => $subject->getKey(),
            'reason' => $reason,
            'metadata' => $metadata,
            'correlation_id' => is_string($correlationId) ? $correlationId : (string) Str::uuid(),
        ]);
    }
}
