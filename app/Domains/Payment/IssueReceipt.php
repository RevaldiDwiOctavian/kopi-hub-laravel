<?php

namespace App\Domains\Payment;

use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderItem;
use App\Domains\Outlet\Outlet;

class IssueReceipt
{
    /** The caller holds the order lock and records settlement in the same transaction. */
    public function issue(Order $order, Payment $payment): Receipt
    {
        $number = $order->receipt_sequence_no ?? 'KH-'.strtoupper($order->public_id);
        $order->update(['receipt_sequence_no' => $number]);

        return Receipt::query()->create([
            'outlet_id' => $order->outlet_id,
            'order_id' => $order->getKey(),
            'payment_id' => $payment->getKey(),
            'receipt_number' => $number,
            'issued_at' => $payment->getAttribute('confirmed_at'),
            'receipt_snapshot' => [
                'outlet_name' => Outlet::query()->whereKey($order->outlet_id)->value('name'),
                'order_code' => $order->short_code,
                'table_number' => $order->table->table_number,
                'items' => $order->items()->where('item_status', 'ACTIVE')->orderBy('id')->get()->map(fn (OrderItem $item) => [
                    'name' => $item->product_name_snapshot,
                    'quantity' => $item->quantity,
                    'notes' => $item->notes,
                    'modifiers' => $item->modifiers_snapshot,
                    'unit_base_price' => $item->unit_base_price,
                    'modifiers_total_per_unit' => $item->modifiers_total_per_unit,
                    'line_total' => $item->line_total,
                ])->all(),
                'pricing' => $order->only(['subtotal', 'service_charge', 'tax_amount', 'rounding_adjustment', 'grand_total', 'pricing_config_version']),
                'payment' => [
                    ...$payment->only(['method', 'amount_due', 'amount_tendered', 'change_amount', 'currency']),
                    'confirmed_at' => $payment->getAttribute('confirmed_at')->toIso8601String(),
                ],
            ],
        ]);
    }
}
