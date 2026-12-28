<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Payment\Refund;
use App\Models\User;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('corrects the original ticket and implements the approved paid price difference policy', function (string $scenario) {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier, 'table' => $table] = $this->createPilotOrder();
    $outlet->update(['is_service_open' => true]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 30000]);
    $group = ModifierGroup::query()->create(['outlet_id' => $outlet->id, 'name' => 'Susu', 'min_select' => 0, 'max_select' => 1]);
    $product->modifierGroups()->attach($group);
    $original = $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Oat', 'price_delta' => 5000]);
    $premium = $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Premium', 'price_delta' => 12000]);
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID', 'payment_expires_at' => null]);
    $item = $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'quantity' => 1, 'unit_base_price' => 30000,
        'modifiers_total_per_unit' => 5000, 'line_total' => 35000,
        'modifiers_snapshot' => [['id' => (string) $original->id, 'name' => 'Oat', 'price_delta' => 5000]],
    ]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $this->actingAs($cashier)->withCredentials()->withCookie(config('session.cookie'), str_repeat('c', 40))->withSession(['token_version' => 0]);
    $this->freezeSecond();
    if ($scenario !== 'same price') {
        $attempt = $this->postJson(route('pos.orders.start-payment', $order), ['method' => 'EDC_DEBIT'], ['Idempotency-Key' => 'pay'])->assertOk()->json('attempt_public_id');
        $this->postJson(route('pos.orders.confirm-payment', $order), [
            'attempt_public_id' => $attempt, 'method' => 'EDC_DEBIT', 'amount_tendered' => 35000,
        ], ['Idempotency-Key' => 'confirmed'])->assertOk();
    }
    $options = match ($scenario) {
        'same price' => [(string) $original->id],
        'cheaper' => [],
        'more expensive' => [(string) $premium->id],
    };
    $route = route('pos.orders.correct-same-price', $order);
    $payload = ['item_id' => $item->id, 'modifier_option_ids' => $options, 'notes' => 'Gula sedikit', 'reason' => 'Permintaan pelanggan', 'customer_confirmed' => true];
    $approval = $this->postJson($route, $payload, ['Idempotency-Key' => 'correct'])->assertOk()->json('approval_id');
    $this->postJson($route, $payload, ['Idempotency-Key' => 'correct'])->assertOk()->assertJsonPath('approval_id', $approval);
    if ($scenario === 'same price') {
        expect($approval)->toBeNull()->and($item->refresh()->notes)->toBe('Gula sedikit')->and($ticket->refresh()->revision)->toBe(2);
        $this->assertDatabaseCount('order_revisions', 1);

        return;
    }

    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    $refund = Refund::query()->sole();
    expect($refund->amount)->toBe($scenario === 'cheaper' ? 5000 : 35000);
    expect($order->refresh()->order_status)->toBe($scenario === 'cheaper' ? 'OPEN' : 'CANCELLED');
    expect($order->grand_total)->toBe($scenario === 'cheaper' ? 30000 : 0);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount_due' => 35000]);

    if ($scenario === 'more expensive') {
        $this->actingAs($cashier);
        $cart = ['items' => [['product_id' => $product->public_id, 'quantity' => 1, 'modifier_option_ids' => $options]]];
        $quoteRoute = route('pos.orders.reorder-quote', $order);
        $this->postJson($quoteRoute, $cart)->assertConflict();
        $ref = $this->postJson(route('pos.refunds.start', $refund), [], ['Idempotency-Key' => 'full-refund'])->assertOk()->json('disbursement_reference');
        $this->postJson(route('pos.refunds.disburse', $refund), ['disbursement_reference' => $ref, 'outcome' => 'COMPLETED', 'evidence' => 'Reversal selesai'])->assertOk();
        $quote = $this->postJson($quoteRoute, $cart)->assertOk()->assertJsonPath('quote.pricing.grand_total', 42000)->json('quote.quote_token');
        $replacement = route('pos.orders.replacement', $order);
        $new = $this->postJson($replacement, [...$cart, 'quote_token' => $quote], ['Idempotency-Key' => 'replace'])->assertOk()->json('replacement_id');
        $this->postJson($replacement, [...$cart, 'quote_token' => $quote], ['Idempotency-Key' => 'retry-replace'])->assertOk()->assertJsonPath('replacement_id', $new);
        $this->assertDatabaseHas('orders', ['public_id' => $new, 'replaced_from_order_id' => $order->id, 'replacement_reason' => 'PAID_PRICE_INCREASE']);
    }
})->with(['same price', 'cheaper', 'more expensive']);
