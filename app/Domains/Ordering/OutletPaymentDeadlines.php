<?php

namespace App\Domains\Ordering;

use App\Domains\Identity\AuditLog;
use App\Domains\Identity\AuditWriter;
use App\Domains\Outlet\Outlet;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

class OutletPaymentDeadlines
{
    public function __construct(private readonly AuditWriter $audit) {}

    /** @return array{duration_minutes: int, ends_at: string, updated_orders: int} */
    public function extend(Outlet $outlet, User $actor, int $duration, int $period, string $reason, string $key): array
    {
        return DB::transaction(function () use ($outlet, $actor, $duration, $period, $reason, $key): array {
            $outlet = Outlet::query()->whereKey($outlet->getKey())->lockForUpdate()->firstOrFail();
            $key = hash('sha256', $actor->id.':'.$key);
            $requestHash = hash('sha256', json_encode([$duration, $period, $reason], JSON_THROW_ON_ERROR));
            $prior = AuditLog::query()->where('outlet_id', $outlet->id)->where('subject_type', 'outlets')
                ->where('subject_id', $outlet->id)->where('action', 'pos.payment_deadline_extended')
                ->where('metadata->request_key', $key)->first();

            if ($prior !== null) {
                if (data_get($prior->metadata, 'request_hash') !== $requestHash) {
                    throw new BusinessConflict('IDEMPOTENCY_CONFLICT', 'Kunci perpanjangan sudah dipakai dengan rincian yang berbeda.');
                }

                return [
                    'duration_minutes' => (int) data_get($prior->metadata, 'duration_minutes'),
                    'ends_at' => (string) data_get($prior->metadata, 'ends_at'),
                    'updated_orders' => (int) data_get($prior->metadata, 'updated_orders'),
                ];
            }
            $orders = Order::query()->where('outlet_id', $outlet->id)
                ->where('payment_flow', 'PAY_AT_OUTLET_PREPAID')->where('order_status', 'OPEN')
                ->where('payment_status', 'UNPAID')->where('payment_expires_at', '>', now())
                ->orderBy('id')->lockForUpdate()->get();
            $now = now();
            $previousEnd = $outlet->pay_at_outlet_extended_until;
            $end = $now->addMinutes($period);
            $duration = max($duration, $outlet->paymentWindowMinutesAt($now));

            if ($previousEnd !== null && $previousEnd->greaterThan($end)) {
                $end = $previousEnd;
            }

            $outlet->update(['pay_at_outlet_active_minutes' => $duration, 'pay_at_outlet_extended_until' => $end]);
            $updated = 0;

            foreach ($orders as $order) {
                $current = $order->payment_expires_at;
                $proposed = $order->placed_at->addMinutes($duration);

                if ($current === null || $current->lessThanOrEqualTo($now) || $proposed->lessThanOrEqualTo($current)
                    || $order->payments()->whereIn('status', ['IN_PROGRESS', 'NEEDS_REVIEW', 'CONFIRMED'])->exists()) {
                    continue;
                }

                $order->update(['payment_expires_at' => $proposed]);
                ScreenChanged::order($order);
                $updated++;
            }

            $result = ['duration_minutes' => $duration, 'ends_at' => $end->toIso8601String(), 'updated_orders' => $updated];
            $this->audit->record($actor, 'pos.payment_deadline_extended', $outlet,
                [...$result, 'request_key' => $key, 'request_hash' => $requestHash], $reason);
            ScreenChanged::cash((int) $outlet->id);

            return $result;
        });
    }

    /** @return array{expired: int, reviewed: int, restored: int} */
    public function sweep(): array
    {
        $count = ['expired' => 0, 'reviewed' => 0, 'restored' => 0];
        $snapshot = now();
        Order::query()->where('payment_flow', 'PAY_AT_OUTLET_PREPAID')->where('order_status', 'OPEN')
            ->whereIn('payment_status', ['UNPAID', 'IN_PROGRESS'])->where('payment_expires_at', '<=', $snapshot)
            ->select('id')->chunkById(100, function ($orders) use (&$count): void {
                foreach ($orders as $candidate) {
                    $result = $this->expire((int) $candidate->id);

                    $count['expired'] += (int) ($result === 'expired');
                    $count['reviewed'] += (int) ($result === 'reviewed');
                }
            });

        Outlet::query()->where('pay_at_outlet_extended_until', '<=', $snapshot)->select('id')
            ->chunkById(100, function ($outlets) use (&$count): void {
                foreach ($outlets as $candidate) {
                    $count['restored'] += (int) DB::transaction(function () use ($candidate): bool {
                        $outlet = Outlet::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();

                        if ($outlet->pay_at_outlet_extended_until === null || $outlet->pay_at_outlet_extended_until->isFuture()) {
                            return false;
                        }

                        $outlet->update(['pay_at_outlet_active_minutes' => null, 'pay_at_outlet_extended_until' => null]);
                        $this->audit->system((int) $outlet->id, 'pos.payment_deadline_restored', $outlet);
                        ScreenChanged::cash((int) $outlet->id);

                        return true;
                    });
                }
            });

        return $count;
    }

    private function expire(int $id): ?string
    {
        return DB::transaction(function () use ($id): ?string {
            $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $deadline = $order->payment_expires_at;

            if ($order->order_status !== 'OPEN' || $deadline === null || $deadline->isFuture()
                || ! in_array($order->payment_status, ['UNPAID', 'IN_PROGRESS'], true)
                || $order->payments()->where('status', 'CONFIRMED')->exists()) {
                return null;
            }

            $payment = $order->payments()->whereIn('status', ['IN_PROGRESS', 'NEEDS_REVIEW'])
                ->whereNull('review_resolution')->first();

            if ($payment !== null || $order->payment_status === 'IN_PROGRESS') {
                $payment?->update(['status' => 'NEEDS_REVIEW']);
                $order->update(['payment_status' => 'NEEDS_REVIEW']);
                $this->audit->system((int) $order->outlet_id, 'pos.payment_review_required', $payment ?? $order,
                    ['order_id' => $order->id, 'cause' => 'DEADLINE_REACHED_WITH_UNCERTAIN_RESULT']);
                ScreenChanged::order($order);

                return 'reviewed';
            }

            $order->update(['order_status' => 'EXPIRED', 'closed_at' => now()]);
            $this->audit->system((int) $order->outlet_id, 'order.payment_expired', $order);
            ScreenChanged::order($order);

            return 'expired';
        });
    }
}
