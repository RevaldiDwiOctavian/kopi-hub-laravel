<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\Order;
use App\Domains\Payment\Receipt;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function settleReceiptOrder(Order $order): void
{
    $attempt = test()->postJson(route('pos.orders.start-payment', $order), [
        'method' => 'EDC_DEBIT',
    ], ['Idempotency-Key' => 'receipt-start'])->assertOk()->json('attempt_public_id');
    test()->postJson(route('pos.orders.confirm-payment', $order), [
        'attempt_public_id' => $attempt, 'method' => 'EDC_DEBIT', 'amount_tendered' => 35_000, 'external_proof_ref' => 'PRIVATE-PROOF',
    ], ['Idempotency-Key' => 'receipt-confirm'])->assertOk();
}

it('serves the original settled receipt to the guest and reprints it at POS', function () {
    ['order' => $order, 'table' => $table, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $outlet->update(['name' => 'Kopi Demo']);
    $table->update(['qr_token' => str_repeat('a', 64)]);
    $this->withCredentials()->withCookie(config('session.cookie'), str_repeat('a', 40));
    $this->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $visit = GuestSession::query()->sole();
    $order->update(['guest_session_id' => $visit->id, 'short_code' => 'LT573', 'subtotal' => 33_000, 'service_charge' => 1000, 'tax_amount' => 1000]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 30_000]);
    $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'quantity' => 1,
        'modifiers_snapshot' => [['name' => 'Oat', 'price_delta' => 3000]],
        'unit_base_price' => 30_000, 'modifiers_total_per_unit' => 3000, 'line_total' => 33_000,
    ]);

    $this->get(route('guest.orders.receipt', $order))->assertNotFound();
    $this->get(route('guest.orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('order.hasReceipt', false)->etc());
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $this->freezeSecond();
    settleReceiptOrder($order);
    $receipt = Receipt::query()->sole();

    $product->update(['name' => 'Latte baru', 'base_price' => 55_000]);
    $outlet->update(['name' => 'Nama outlet baru']);
    $table->update(['table_number' => '12']);
    $visit->update(['status' => 'ENDED', 'ended_at' => now(), 'end_reason' => 'TTL_EXPIRED']);
    $this->get(route('guest.orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('order.hasReceipt', true)->etc());
    $this->get(route('guest.orders.receipt', $order))->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => $page->component('DigitalReceipt')->where('canPrint', false)
            ->where('printCount', null)->where('number', $receipt->receipt_number)
            ->where('snapshot.outlet_name', 'Kopi Demo')->where('snapshot.order_code', $order->short_code)
            ->where('snapshot.table_number', '07')->where('snapshot.items.0.name', 'Latte')
            ->where('snapshot.items.0.modifiers.0.name', 'Oat')->where('snapshot.items.0.line_total', 33_000)
            ->where('snapshot.pricing.grand_total', 35_000)->where('snapshot.pricing.service_charge', 1000)
            ->where('snapshot.pricing.tax_amount', 1000)->where('snapshot.payment.method', 'EDC_DEBIT')
            ->where('snapshot.payment.confirmed_at', now()->toIso8601String())->missing('snapshot.payment.external_proof_ref')->etc());

    $this->get(route('pos.index', ['code' => $order->short_code, 'order' => $order->public_id]))
        ->assertInertia(fn (Assert $page) => $page->where('selected.hasReceipt', true)->where('groups.history.orders.0.id', $order->public_id)->etc());
    $this->get(route('pos.orders.receipt', $order))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canPrint', true)->where('printCount', 0)->etc());
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 57])
        ->assertUnprocessable()->assertJsonValidationErrors('width');
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 58])->assertOk()->assertJsonPath('print_count', 1);
    $this->actingAs(User::factory()->staff($outlet)->create())->withSession(['token_version' => 0]);
    $this->travel(10)->seconds();
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 80])->assertOk()->assertJsonPath('print_count', 2);
    $this->get(route('pos.orders.receipt', $order))->assertInertia(fn (Assert $page) => $page->where('printCount', 2)->etc());
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseCount('cash_movements', 0);
    expect($receipt->fresh()->receipt_snapshot)->toBe($receipt->receipt_snapshot)
        ->and($receipt->fresh()->last_printed_at->toIso8601String())->toBe(now()->toIso8601String());
});

it('blocks other browsers, outlets, and staff without POS access', function () {
    ['order' => $order, 'table' => $table, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $table->update(['qr_token' => str_repeat('b', 64)]);
    $this->withCredentials()->withCookie(config('session.cookie'), str_repeat('b', 40));
    $this->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $order->update(['guest_session_id' => GuestSession::query()->sole()->id]);
    $this->getJson(route('pos.orders.receipt', $order))->assertUnauthorized();
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 58])->assertUnauthorized();
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $this->get(route('pos.orders.receipt', $order))->assertNotFound();
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 58])->assertNotFound();
    settleReceiptOrder($order);

    $this->flushSession();
    $this->withCookie(config('session.cookie'), str_repeat('c', 40));
    $this->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $this->get(route('guest.orders.receipt', $order))->assertNotFound();
    ['cashier' => $foreign] = $this->createPilotOrder();
    $this->actingAs($foreign)->withSession(['token_version' => 0]);
    $this->get(route('pos.orders.receipt', $order))->assertNotFound();
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 58])->assertNotFound();
    $this->actingAs(User::factory()->staff($outlet, 'BARISTA')->create())->withSession(['token_version' => 0]);
    $this->get(route('pos.orders.receipt', $order))->assertForbidden();
    $this->postJson(route('pos.orders.receipt-print', $order), ['width' => 80])->assertForbidden();
    expect(Receipt::query()->sole()->print_count)->toBe(0);
});
