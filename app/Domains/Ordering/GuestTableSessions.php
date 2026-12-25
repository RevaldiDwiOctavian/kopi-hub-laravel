<?php

namespace App\Domains\Ordering;

use App\Domains\Outlet\Table;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

class GuestTableSessions
{
    private const CURRENT = 'guest_table.current';

    private const TOKENS = 'guest_table.tokens';

    public function start(Session $browser, string $qrToken): void
    {
        DB::transaction(function () use ($browser, $qrToken): void {
            $table = Table::query()->where('qr_token', $qrToken)->where('is_active', true)
                ->lockForUpdate()->firstOrFail();
            $current = $this->lookupCurrent($browser);

            if ($current !== null && $current->table_id === $table->getKey()
                && $current->qr_version_at_scan === (int) $table->getAttribute('qr_version')
                && $this->canPlaceOrders($current)) {
                $this->touch($current);

                return;
            }

            $token = bin2hex(random_bytes(32));
            $now = now();
            $visit = GuestSession::query()->create([
                'table_id' => $table->getKey(),
                'outlet_id' => $table->outlet_id,
                'qr_version_at_scan' => $table->getAttribute('qr_version'),
                'session_token_hash' => hash('sha256', $token),
                'last_active_at' => $now,
                'expires_at' => $now->copy()->addMinutes($this->idleMinutes()),
            ]);

            $browser->put(self::TOKENS.'.'.$visit->getKey(), $token);
            $browser->put(self::CURRENT, $visit->getKey());
        });
    }

    public function current(Session $browser, bool $refreshActivity = true): ?GuestSession
    {
        $visit = $this->lookupCurrent($browser);

        if ($visit !== null) {
            if ($refreshActivity && $this->canPlaceOrders($visit)) {
                $this->touch($visit);
            } elseif ($visit->status === 'ACTIVE' && ! $this->canPlaceOrders($visit)) {
                $this->expireIdle((int) $visit->getKey());
            }

            $visit->refresh();
        }

        return $visit;
    }

    public function canPlaceOrders(GuestSession $visit): bool
    {
        return $visit->status === 'ACTIVE' && $visit->expires_at->greaterThan(now());
    }

    public function ownsOrder(Session $browser, Order $order): bool
    {
        $id = $order->getAttribute('guest_session_id');

        return is_int($id) && $this->ownedVisit($browser, $id) !== null;
    }

    public function expireIdle(?int $visitId = null): int
    {
        $now = now();
        $query = GuestSession::query()->where('status', 'ACTIVE')->where('expires_at', '<=', $now);

        if ($visitId !== null) {
            $query->whereKey($visitId);
        }

        return $query->update(['status' => 'ENDED', 'ended_at' => $now, 'end_reason' => 'TTL_EXPIRED']);
    }

    public function endForTable(Table $table, User $actor, string $reason): int
    {
        return GuestSession::query()->where('table_id', $table->getKey())->where('status', 'ACTIVE')
            ->update([
                'status' => 'ENDED',
                'ended_at' => now(),
                'end_reason' => $reason,
                'ended_by_user_id' => $actor->id,
            ]);
    }

    private function touch(GuestSession $visit): void
    {
        $now = now();
        GuestSession::query()->whereKey($visit->getKey())->where('status', 'ACTIVE')->where('expires_at', '>', $now)
            ->update(['last_active_at' => $now, 'expires_at' => $now->copy()->addMinutes($this->idleMinutes())]);
    }

    private function lookupCurrent(Session $browser): ?GuestSession
    {
        $id = $browser->get(self::CURRENT);

        return is_int($id) ? $this->ownedVisit($browser, $id) : null;
    }

    private function ownedVisit(Session $browser, int $id): ?GuestSession
    {
        $token = $browser->get(self::TOKENS.'.'.$id);

        return is_string($token)
            ? GuestSession::query()->whereKey($id)->where('session_token_hash', hash('sha256', $token))->first()
            : null;
    }

    private function idleMinutes(): int
    {
        return (int) config('session.guest_table_idle_minutes');
    }
}
