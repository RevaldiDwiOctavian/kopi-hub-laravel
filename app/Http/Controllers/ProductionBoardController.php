<?php

namespace App\Http\Controllers;

use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Kitchen\TicketItem;
use App\Domains\Kitchen\TicketWorkflow;
use App\Domains\Ordering\CancelOrder;
use App\Domains\Ordering\OrderCorrection;
use App\Domains\Outlet\Table;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ProductionBoardController extends Controller
{
    public function index(Request $request): Response
    {
        $board = (string) $request->route('board');
        $actor = $this->actor($request, match ($board) {
            'kds' => 'operateBar',
            'delivery' => 'deliver',
            'pos' => 'operatePos',
            default => abort(404),
        });
        $staff = User::query()->where('outlet_id', $actor->outlet_id)->orderBy('name')->orderBy('id')->get()
            ->keyBy('id');
        $tickets = ProductionTicket::query()->where('outlet_id', $actor->outlet_id)
            ->with(['order', 'table', 'items.orderItem', 'pendingCancellation'])
            ->when($board === 'kds', fn ($query) => $query->whereIn('production_status', ['QUEUED', 'BREWING', 'READY'])
                ->whereNotIn('delivery_status', ['DELIVERED', 'CANCELLED']))
            ->when($board === 'delivery', fn ($query) => $query->whereIn('delivery_status', ['WAITING_PICKUP', 'DELIVERING']))
            ->when($board === 'pos', fn ($query) => $query->whereNotIn('delivery_status', ['DELIVERED', 'CANCELLED']))
            ->orderBy('queued_at')->orderBy('id')->get();

        return Inertia::render('ProductionBoard', [
            'board' => $board,
            'outletId' => $actor->outlet_id,
            'actorId' => $actor->id,
            'manager' => $actor->role === 'MANAGER',
            'tables' => $board === 'pos' ? Table::query()->where('outlet_id', $actor->outlet_id)->where('is_active', true)
                ->orderBy('table_number')->get(['public_id', 'table_number']) : [],
            'tickets' => $tickets->map(function (ProductionTicket $ticket) use ($staff): array {
                $barista = $ticket->getAttribute('claimed_by_barista_id');
                $runner = $ticket->getAttribute('assigned_runner_id');

                return [
                    'id' => $ticket->getRouteKey(),
                    'shortCode' => $ticket->order->getAttribute('short_code'),
                    'type' => $ticket->getAttribute('ticket_type'),
                    'tableNumber' => $ticket->table->getAttribute('table_number'),
                    'queuedAt' => $ticket->getAttribute('queued_at')->toIso8601String(),
                    'production' => $ticket->getAttribute('production_status'),
                    'delivery' => $ticket->getAttribute('delivery_status'),
                    'revision' => $ticket->getAttribute('revision'),
                    'hasIssue' => $ticket->getAttribute('has_issue'),
                    'withdrawalPending' => $ticket->getAttribute('pending_cancellation_approval_id') !== null,
                    'withdrawalApprovalId' => $ticket->pendingCancellation?->public_id,
                    'withdrawalItems' => $ticket->pendingCancellation?->payload['cancellation_items'] ?? [],
                    'baristaId' => $barista,
                    'barista' => $staff->get($barista)?->name,
                    'runnerId' => $runner,
                    'runner' => $staff->get($runner)?->name,
                    'items' => $ticket->items->map(fn (TicketItem $item) => [
                        'id' => $item->getKey(),
                        'name' => $item->orderItem->getAttribute('product_name_snapshot'),
                        'options' => array_column($item->orderItem->getAttribute('modifiers_snapshot'), 'name'),
                        'notes' => $item->orderItem->getAttribute('notes'),
                        'quantity' => $item->getAttribute('quantity'),
                        'status' => $item->getAttribute('item_issue_status'),
                        'issue' => $item->getAttribute('issue_reason'),
                    ])->values()->all(),
                ];
            })->all(),
            'replacements' => $staff->filter(fn (User $user) => $user->is_active
                && match ($board) {
                    'kds' => in_array($user->role, ['MANAGER', 'BARISTA'], true),
                    'delivery' => $user->can_deliver || $user->role === 'MANAGER',
                    default => false,
                })->map(fn (User $user) => ['id' => $user->id, 'publicId' => $user->public_id, 'name' => $user->name])->values()->all(),
        ]);
    }

    public function kitchen(Request $request, ProductionTicket $ticket, string $action, TicketWorkflow $workflow): HttpResponse
    {
        $actor = $this->actor($request, $action === 'takeover' ? 'manage' : 'operateBar');
        $data = $this->validateAction($request, $action);
        $workflow->kitchen($ticket, $actor, $action, $data);

        return response()->noContent();
    }

    public function flagIssue(Request $request, ProductionTicket $ticket, int $ticketItem, TicketWorkflow $workflow): HttpResponse
    {
        $actor = $this->actor($request, 'operateBar');
        $data = $this->validateAction($request, 'flag-issue');
        $workflow->kitchen($ticket, $actor, 'flag-issue', [...$data, 'item_id' => $ticketItem]);

        return response()->noContent();
    }

    public function delivery(Request $request, ProductionTicket $ticket, string $action, TicketWorkflow $workflow): HttpResponse
    {
        $actor = $this->actor($request, $action === 'takeover' ? 'manage' : 'deliver');
        $data = $this->validateAction($request, $action);
        $workflow->delivery($ticket, $actor, $action, $data);

        return response()->noContent();
    }

    public function resolveWithdrawal(Request $request, ProductionTicket $ticket, CancelOrder $cancellations, OrderCorrection $corrections): HttpResponse
    {
        $actor = $this->actor($request, 'deliver');
        $data = $request->validate([
            'approval_id' => ['required', 'ulid'],
            'revision' => ['required', 'integer', 'min:1'],
            'outcome' => ['required', Rule::in(['WITHDRAWN', 'ALREADY_DELIVERED'])],
            'reason' => ['required', 'string', 'max:250'],
        ]);
        $cancellations->confirm($ticket, $actor, $data['approval_id'], (int) $data['revision'], $data['outcome'] === 'WITHDRAWN', $data['reason'], $corrections->applyWithdrawn(...));

        return response()->noContent();
    }

    public function move(Request $request, ProductionTicket $ticket, TicketWorkflow $workflow): HttpResponse
    {
        $actor = $this->actor($request, 'operatePos');
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'table_id' => ['required', 'ulid'],
            'reason' => ['required', 'string', 'max:250'],
        ]);
        $workflow->move($ticket, $actor, (int) $data['revision'], $data['table_id'], $data['reason']);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validateAction(Request $request, string $action): array
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'staff_id' => [Rule::requiredIf(in_array($action, ['takeover', 'handoff'], true)), 'ulid'],
            'reason' => [Rule::requiredIf(in_array($action, ['takeover', 'handoff', 'return-ready', 'flag-issue'], true)), 'string', 'max:250'],
        ]);
        $data['revision'] = (int) $data['revision'];

        return $data;
    }

    private function actor(Request $request, string $ability): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize($ability, $actor->outlet()->firstOrFail());

        return $actor;
    }
}
