<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\Order;
use App\Domains\Payment\QrisSimulation;
use App\Domains\Payment\ReconcileSimulatedQris;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuestQrisController extends Controller
{
    public function __construct(private readonly GuestTableSessions $sessions) {}

    public function start(Request $request, Order $order, QrisSimulation $simulation): JsonResponse
    {
        $this->authorizeSimulation($request, $order);

        return response()->json($simulation->result($simulation->start($order)))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, Order $order, QrisSimulation $simulation): JsonResponse
    {
        $this->authorizeSimulation($request, $order);

        return response()->json($simulation->result($simulation->find($order)))->header('Cache-Control', 'private, no-store');
    }

    public function simulatePaid(Request $request, Order $order, QrisSimulation $simulation, ReconcileSimulatedQris $reconcile): JsonResponse
    {
        $this->authorizeSimulation($request, $order);

        $payment = $reconcile->handle($simulation->simulatePaid($order));

        return response()->json($simulation->result($payment))->header('Cache-Control', 'private, no-store');
    }

    public function reconcile(Request $request, Order $order, QrisSimulation $simulation, ReconcileSimulatedQris $reconcile): JsonResponse
    {
        $this->authorizeSimulation($request, $order);
        $payment = $reconcile->handle($simulation->find($order));

        return response()->json($simulation->result($payment))->header('Cache-Control', 'private, no-store');
    }

    private function authorizeSimulation(Request $request, Order $order): void
    {
        abort_unless(app()->environment('local', 'testing') && config('services.qris_simulation.enabled') === true
            && $order->payment_flow === 'QRIS_PREPAID' && $this->sessions->ownsOrder($request->session(), $order), 404);
    }
}
