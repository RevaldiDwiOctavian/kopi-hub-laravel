<?php

namespace App\Domains\Payment;

use App\Domains\Ordering\Order;
use App\Support\BusinessConflict;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrisSimulation
{
    public const PROVIDER = 'SIMULATOR';

    public function start(Order $order): Payment
    {
        $attempt = DB::transaction(function () use ($order): Payment {
            $locked = $this->lockOrder($order);
            $existing = $locked->payments()->where('method', 'QRIS_GATEWAY')->latest('id')->first();

            if ($existing !== null) {
                abort_unless($existing->gateway_provider === self::PROVIDER, 404);

                return $existing;
            }

            $this->ensurePayable($locked);
            $now = now();

            return $locked->payments()->create([
                'outlet_id' => $locked->outlet_id,
                'method' => 'QRIS_GATEWAY',
                'status' => 'PENDING',
                'amount_due' => $locked->grand_total,
                'currency' => 'IDR',
                'gateway_provider' => self::PROVIDER,
                'merchant_attempt_ref' => 'SIM-'.Str::ulid(),
                'initiated_at' => $now,
                'qris_expires_at' => $now->copy()->addMinutes(15),
            ]);
        });

        return DB::transaction(function () use ($order, $attempt): Payment {
            $locked = $this->lockOrder($order);
            $current = $locked->payments()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();

            if ($current->provider_paid_at === null) {
                $this->ensurePayable($locked);
            }

            if ($this->status($current, now()) === 'CREATING') {
                $current->update([
                    'gateway_reference_id' => $current->merchant_attempt_ref,
                    'qris_payload' => 'KOPIHUB-SIMULATION:'.$current->merchant_attempt_ref,
                ]);
            }

            return $current;
        });
    }

    public function find(Order $order): Payment
    {
        return $order->payments()->where('method', 'QRIS_GATEWAY')
            ->where('gateway_provider', self::PROVIDER)->latest('id')->firstOrFail();
    }

    public function simulatePaid(Order $order): Payment
    {
        return DB::transaction(function () use ($order): Payment {
            $locked = $this->lockOrder($order);
            $attempt = $locked->payments()->where('method', 'QRIS_GATEWAY')
                ->where('gateway_provider', self::PROVIDER)->latest('id')->lockForUpdate()->firstOrFail();
            $receivedAt = now();
            $status = $this->status($attempt, $receivedAt);

            if ($status === 'PAID') {
                return $attempt;
            }

            $this->ensurePayable($locked);
            if ($status !== 'PENDING') {
                throw new BusinessConflict('QRIS_SIMULATION_NOT_PAYABLE', 'Percobaan simulasi belum siap atau sudah kedaluwarsa.');
            }

            $attempt->update(['provider_paid_at' => $receivedAt]);

            return $attempt;
        });
    }

    /** @return array<string, mixed> */
    public function result(Payment $attempt): array
    {
        $status = $this->status($attempt, now());

        return [
            'simulated' => true,
            'attempt_public_id' => $attempt->public_id,
            'merchant_reference' => $attempt->merchant_attempt_ref,
            'status' => $status,
            'settlement_status' => $attempt->status,
            'amount' => (int) $attempt->amount_due,
            'currency' => $attempt->currency,
            'expires_at' => $attempt->qris_expires_at?->toIso8601String(),
            'paid_at' => $attempt->provider_paid_at?->toIso8601String(),
            'payload' => $status === 'PENDING' ? $attempt->qris_payload : null,
            'receipt_public_id' => $attempt->status === 'CONFIRMED' ? $attempt->receipt?->public_id : null,
        ];
    }

    private function status(Payment $attempt, CarbonInterface $at): string
    {
        if ($attempt->provider_paid_at !== null) {
            return 'PAID';
        }

        if ($attempt->qris_expires_at?->lessThanOrEqualTo($at)) {
            return 'EXPIRED';
        }

        return $attempt->gateway_reference_id === null ? 'CREATING' : 'PENDING';
    }

    private function lockOrder(Order $order): Order
    {
        $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
        abort_unless($locked->payment_flow === 'QRIS_PREPAID', 404);

        return $locked;
    }

    private function ensurePayable(Order $order): void
    {
        if ($order->order_status !== 'OPEN' || $order->payment_status !== 'UNPAID') {
            throw new BusinessConflict('QRIS_SIMULATION_NOT_PAYABLE', 'Pesanan ini tidak dapat dibayar melalui simulasi.');
        }
    }
}
