<?php

use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('counts first visible tickets once and compares median queue observations by matching time window', function () {
    $this->freezeSecond();
    ['order' => $order, 'outlet' => $outlet, 'table' => $table, 'cashier' => $cashier] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID']);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $unseen = Order::factory()->inOutlet($outlet, $table, 1)->create(['payment_flow' => 'PAY_LATER_POSTPAID']);
    app(QueuePrimaryTicket::class)->queue($unseen);
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $this->travel(2)->seconds();
    $payload = ['tickets' => [['id' => $ticket->public_id, 'duplicate' => false]]];
    $this->actingAs($cashier)->withSession(['token_version' => 0])->postJson(route('kds.observe'), $payload)->assertForbidden();
    $this->actingAs($barista)->postJson(route('kds.observe'), $payload)->assertNoContent();
    $first = DB::table('production_tickets')->where('id', $ticket->id)->value('first_seen_at');
    $this->travel(2)->seconds();
    $payload['tickets'][0]['duplicate'] = true;
    $this->postJson(route('kds.observe'), $payload)->assertNoContent();
    expect(DB::table('production_tickets')->where('id', $ticket->id)->value('first_seen_at'))->toBe($first);

    $this->actingAs($manager);
    $observation = ['comparison_window' => 'Sabtu sore', 'observed_at' => now()->toIso8601String()];
    foreach ([['BASELINE', 30], ['BASELINE', 60], ['PILOT', 15]] as $index => [$period, $seconds]) {
        $this->postJson(route('manager.reports.record-queue'), [...$observation, 'period' => $period, 'wait_seconds' => $seconds],
            ['Idempotency-Key' => 'queue-'.$index])->assertOk();
    }
    $this->get(route('manager.reports.pilot-metrics'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('PilotMetrics')->where('tickets.total', 2)->where('tickets.onTime', 1)
        ->where('tickets.unseen', 1)->where('tickets.duplicates', 1)->where('queue.0.median_wait', 45)->etc());
});
