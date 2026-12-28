<?php

namespace App\Http\Controllers;

use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Ordering\Order;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PilotMetricsController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $this->actor($request, 'manage');
        $data = $request->validate(['hours' => ['nullable', Rule::in([8, 24, 72, 168])]]);
        $hours = (int) ($data['hours'] ?? 8);
        $now = now();
        $from = $now->copy()->subHours($hours);
        $matured = $now->copy()->subSeconds(3);
        $tickets = DB::table('production_tickets')->where('outlet_id', $actor->outlet_id)
            ->where('ticket_type', 'PRIMARY')->whereBetween('queued_at', [$from, $matured])
            ->where('production_status', '<>', 'CANCELLED');
        $summary = $tickets->selectRaw("
            count(*) AS total,
            count(*) FILTER (WHERE first_seen_at IS NULL) AS unseen,
            count(*) FILTER (WHERE display_duplicate) AS duplicates,
            count(*) FILTER (WHERE first_seen_at <= queued_at + interval '3 seconds') AS on_time,
            percentile_cont(0.5) WITHIN GROUP (ORDER BY extract(epoch FROM ready_at - queued_at))
                FILTER (WHERE ready_at IS NOT NULL) AS median_ready,
            percentile_cont(0.5) WITHIN GROUP (ORDER BY extract(epoch FROM delivered_at - ready_at))
                FILTER (WHERE delivered_at IS NOT NULL AND ready_at IS NOT NULL) AS median_delivery
        ")->first();
        $observations = DB::table('pilot_queue_observations')->where('outlet_id', $actor->outlet_id)
            ->selectRaw('comparison_window, period, count(*) AS samples, percentile_cont(0.5) WITHIN GROUP (ORDER BY wait_seconds) AS median_wait')
            ->groupBy('comparison_window', 'period')->orderBy('comparison_window')->orderBy('period')->get()
            ->map(fn ($sample) => [
                'comparison_window' => $sample->comparison_window, 'period' => $sample->period,
                'samples' => (int) $sample->samples, 'median_wait' => (float) $sample->median_wait,
            ]);
        $flows = Order::query()->where('outlet_id', $actor->outlet_id)->where('placed_at', '>=', $from)
            ->selectRaw('payment_flow, count(*) AS total')->groupBy('payment_flow')->pluck('total', 'payment_flow');

        return Inertia::render('PilotMetrics', [
            'hours' => $hours, 'flows' => $flows, 'queue' => $observations,
            'tickets' => [
                'total' => (int) $summary->total, 'unseen' => (int) $summary->unseen, 'duplicates' => (int) $summary->duplicates,
                'onTime' => (int) $summary->on_time,
                'medianReady' => $summary->median_ready === null ? null : (float) $summary->median_ready,
                'medianDelivery' => $summary->median_delivery === null ? null : (float) $summary->median_delivery,
            ],
        ]);
    }

    public function recordQueue(Request $request): JsonResponse
    {
        $actor = $this->actor($request, 'manage');
        $data = $request->validate([
            'period' => ['required', Rule::in(['BASELINE', 'PILOT'])],
            'comparison_window' => ['required', 'string', 'max:80'],
            'observed_at' => ['required', 'date', 'before_or_equal:now'],
            'wait_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
        ]);
        $key = hash('sha256', $actor->id.':'.$request->attributes->get(HandleIdempotencyKey::ATTRIBUTE));
        DB::table('pilot_queue_observations')->insertOrIgnore([
            ...$data, 'outlet_id' => $actor->outlet_id, 'actor_user_id' => $actor->id, 'request_key' => $key,
        ]);

        return response()->json(['saved' => true]);
    }

    public function seen(Request $request): HttpResponse
    {
        $actor = $this->actor($request, 'operateBar');
        $data = $request->validate([
            'tickets' => ['required', 'array', 'list', 'max:100'],
            'tickets.*' => ['required', 'array:id,duplicate'],
            'tickets.*.id' => ['required', 'ulid', 'distinct'],
            'tickets.*.duplicate' => ['required', 'boolean'],
        ]);
        $tickets = ProductionTicket::query()->where('outlet_id', $actor->outlet_id)
            ->whereIn('public_id', array_column($data['tickets'], 'id'));
        $timestamp = now()->format('Y-m-d H:i:s.vP');
        (clone $tickets)->whereNull('first_seen_at')->update(['first_seen_at' => $timestamp]);
        $duplicates = array_column(array_filter($data['tickets'], fn (array $ticket) => $ticket['duplicate']), 'id');
        if ($duplicates !== []) {
            $tickets->whereIn('public_id', $duplicates)->update(['display_duplicate' => true]);
        }

        return response()->noContent();
    }

    private function actor(Request $request, string $ability): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize($ability, $actor->outlet()->firstOrFail());

        return $actor;
    }
}
