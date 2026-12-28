<?php

namespace App\Domains\Payment;

use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Events\ScreenChanged;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReconcileSimulatedQris
{
    public function __construct(
        private readonly IssueReceipt $receipts,
        private readonly QueuePrimaryTicket $tickets,
    ) {}

    public function handle(Payment $attempt): Payment
    {
        abort_unless($attempt->method === 'QRIS_GATEWAY' && $attempt->gateway_provider === QrisSimulation::PROVIDER, 404);

        if ($attempt->provider_paid_at === null) {
            return $attempt;
        }

        $reference = $attempt->gateway_reference_id;
        abort_unless(is_string($reference) && $reference !== '' && $reference === $attempt->merchant_attempt_ref, 409);

        $eventId = $reference.':paid';
        DB::table('payment_webhook_events')->insertOrIgnore([
            'provider' => QrisSimulation::PROVIDER,
            'external_event_id' => $eventId,
            'gateway_reference_id' => $reference,
            'payload' => json_encode([
                'source' => 'laravel_simulator',
                'status' => 'PAID',
                'attempt_public_id' => $attempt->public_id,
                'merchant_reference' => $attempt->merchant_attempt_ref,
                'amount' => (int) $attempt->amount_due,
                'currency' => $attempt->currency,
                'paid_at' => $attempt->provider_paid_at->toIso8601String(),
            ], JSON_THROW_ON_ERROR),
            'signature_valid' => true,
        ]);

        return DB::transaction(function () use ($attempt, $eventId): Payment {
            $order = Order::query()->whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();
            $payment = $order->payments()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            $inbox = DB::table('payment_webhook_events')->where('provider', QrisSimulation::PROVIDER)
                ->where('external_event_id', $eventId);
            $event = (clone $inbox)->lockForUpdate()->firstOrFail();

            if ($event->processing_status === 'PROCESSED') {
                return $payment;
            }

            if ($payment->status !== 'CONFIRMED') {
                $this->apply($order, $payment, json_decode($event->payload, true, flags: JSON_THROW_ON_ERROR));
            }

            $inbox->update(['processing_status' => 'PROCESSED', 'processed_at' => now()]);

            return $payment;
        });
    }

    /** @param array{attempt_public_id: string, merchant_reference: string, amount: int, currency: string, paid_at: string} $evidence */
    private function apply(Order $order, Payment $payment, array $evidence): void
    {
        $paidAt = CarbonImmutable::parse($evidence['paid_at']);
        $amount = $evidence['amount'];
        $alreadyPaid = $order->payments()->where('status', 'CONFIRMED')->exists();
        $canSettle = ! $alreadyPaid && $order->order_status === 'OPEN' && $order->payment_flow === 'QRIS_PREPAID'
            && in_array($order->payment_status, ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW'], true)
            && in_array($payment->status, ['PENDING', 'IN_PROGRESS', 'NEEDS_REVIEW'], true)
            && $payment->receipt_disposition !== 'RECONCILIATION_ONLY'
            && $evidence['attempt_public_id'] === $payment->public_id && $evidence['merchant_reference'] === $payment->merchant_attempt_ref
            && $amount === (int) $payment->amount_due && $amount === (int) $order->grand_total
            && $evidence['currency'] === 'IDR' && $payment->currency === 'IDR'
            && $payment->qris_expires_at !== null
            && $paidAt->greaterThanOrEqualTo($payment->initiated_at) && $paidAt->lessThan($payment->qris_expires_at)
            && ! $paidAt->isFuture();

        if (! $canSettle) {
            $payment->update([
                'status' => 'NEEDS_REVIEW',
                'verified_received_amount' => $amount,
                'receipt_disposition' => 'RECONCILIATION_ONLY',
            ]);
            if (! $alreadyPaid && in_array($order->payment_status, ['UNPAID', 'IN_PROGRESS'], true)) {
                $order->update(['payment_status' => 'NEEDS_REVIEW']);
            }
            ScreenChanged::order($order);

            return;
        }

        $payment->update([
            'status' => 'CONFIRMED',
            'verified_received_amount' => $amount,
            'amount_tendered' => $amount,
            'confirmed_at' => $paidAt,
            'receipt_disposition' => 'ORDER_SETTLEMENT',
        ]);
        $order->update(['payment_status' => 'PAID']);
        $this->receipts->issue($order, $payment);
        $this->tickets->queue($order);
    }
}
