<?php

namespace App\Http\Controllers;

use App\Domains\Catalog\GuestMenu;
use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderRecovery;
use App\Domains\Outlet\Table;
use App\Events\ScreenChanged;
use App\Http\Middleware\ResolveGuestTableSession;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class TableController extends Controller
{
    public function __construct(private readonly GuestTableSessions $sessions) {}

    public function store(Request $request, AuditWriter $audit): RedirectResponse
    {
        $actor = $this->manager($request);
        $data = $this->validateTable($request, $actor);

        DB::transaction(function () use ($actor, $data, $audit): void {
            $table = Table::query()->create([...$data, 'outlet_id' => $actor->outlet_id, 'qr_token' => $this->token()]);
            $audit->record($actor, 'table.created', $table, $table->only(['table_number', 'is_active']));
        });

        return back();
    }

    public function update(Request $request, Table $table, AuditWriter $audit): RedirectResponse
    {
        $actor = $this->manager($request, $table);
        $data = $this->validateTable($request, $actor, $table);

        DB::transaction(function () use ($actor, $table, $data, $audit): void {
            $locked = Table::query()->whereKey($table->getKey())->lockForUpdate()->firstOrFail();
            $locked->update($data);

            if (! $locked->is_active) {
                $this->sessions->endForTable($locked, $actor, 'STAFF_CLEARED_TABLE');
            }

            $audit->record($actor, 'table.updated', $locked, $locked->only(['table_number', 'is_active']));
            ScreenChanged::catalog($locked->outlet_id);
        });

        return back();
    }

    public function rotate(Request $request, Table $table, AuditWriter $audit): RedirectResponse
    {
        $actor = $this->manager($request, $table);

        DB::transaction(function () use ($actor, $table, $audit): void {
            $locked = Table::query()->whereKey($table->getKey())->lockForUpdate()->firstOrFail();
            $locked->update([
                'qr_token' => $this->token(),
                'qr_version' => ((int) $locked->getAttribute('qr_version')) + 1,
            ]);
            $this->sessions->endForTable($locked, $actor, 'QR_ROTATED');
            $audit->record($actor, 'table.qr_rotated', $locked, $locked->only(['qr_version']));
            ScreenChanged::catalog($locked->outlet_id);
        });

        return back();
    }

    public function printable(Request $request, Table $table): Response
    {
        $this->manager($request, $table);
        abort_unless($table->is_active, 404);
        $url = route('tables.scan', ['qrToken' => $table->getAttribute('qr_token')]);
        $writer = new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd));

        $response = Inertia::render('TableQr', [
            'tableNumber' => $table->getAttribute('table_number'),
            'qrImage' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($url)),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function scan(Request $request, string $qrToken): RedirectResponse
    {
        $this->sessions->start($request->session(), $qrToken);

        return to_route('guest.menu')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function menu(Request $request, GuestMenu $menu, GuestTableSessions $sessions, OrderRecovery $recovery): \Inertia\Response
    {
        $visit = $request->attributes->get(ResolveGuestTableSession::ATTRIBUTE);
        $table = $visit instanceof GuestSession ? $visit->table()->firstOrFail() : null;
        $active = $visit instanceof GuestSession && $table->is_active && $this->sessions->canPlaceOrders($visit);
        $outlet = $active ? $table->outlet()->firstOrFail() : null;
        $serviceOpen = $outlet !== null && $outlet->is_service_open;
        $recoveryId = $request->validate(['recovery' => ['nullable', 'ulid']])['recovery'] ?? null;
        $draft = null;

        if ($recoveryId !== null) {
            $source = Order::query()->where('public_id', $recoveryId)->firstOrFail();
            abort_unless($sessions->ownsOrder($request->session(), $source), 404);
            $draft = [
                'id' => $source->public_id,
                'code' => $source->short_code,
                'tableNumber' => $source->table->table_number,
                'available' => $active && $table->getKey() === $source->table_id && $recovery->canRecover($source, guest: true),
                'sameTable' => $active && $table->getKey() === $source->table_id,
                'lines' => $recovery->draft($source),
                'replacementId' => $recovery->replacement($source, guest: true)?->public_id,
            ];
        }

        return Inertia::render('TableLanding', [
            'tableNumber' => $table?->getAttribute('table_number'),
            'sessionActive' => $active,
            'cartScope' => $active ? hash('sha256', 'cart:'.$visit->getAttribute('session_token_hash')) : null,
            'outletName' => $outlet?->getAttribute('name'),
            'outletId' => $outlet?->getKey(),
            'serviceOpen' => $serviceOpen,
            'payLaterAvailable' => $outlet !== null && $outlet->getAttribute('pay_later_enabled') && $outlet->getAttribute('pay_later_max_amount') !== null,
            'pauseReason' => $serviceOpen ? null : $outlet?->getAttribute('service_paused_reason'),
            'categories' => $outlet ? $menu->forOutlet((int) $outlet->getKey()) : [],
            'recovery' => $draft,
            'lastOrderId' => $visit instanceof GuestSession ? Order::query()->where('guest_session_id', $visit->getKey())
                ->orderByDesc('placed_at')->orderByDesc('id')->value('public_id') : null,
        ]);
    }

    public function clearSessions(Request $request, Table $table, AuditWriter $audit): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($actor->outlet_id === $table->outlet_id, 404);
        Gate::authorize('operatePos', $actor->outlet()->firstOrFail());

        $count = DB::transaction(function () use ($table, $actor, $audit): int {
            $locked = Table::query()->whereKey($table->getKey())->lockForUpdate()->firstOrFail();
            $count = $this->sessions->endForTable($locked, $actor, 'STAFF_CLEARED_TABLE');

            if ($count > 0) {
                $audit->record($actor, 'table.sessions_cleared', $locked, ['ended_sessions' => $count]);
                ScreenChanged::catalog($locked->outlet_id);
            }

            return $count;
        });

        return back()->with('status', $count > 0 ? 'Sesi meja telah diakhiri.' : 'Meja tidak memiliki sesi aktif.');
    }

    private function manager(Request $request, ?Table $table = null): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_if($table !== null && $actor->outlet_id !== $table->outlet_id, 404);
        Gate::authorize('manage', $actor->outlet()->firstOrFail());

        return $actor;
    }

    /** @return array<string, mixed> */
    private function validateTable(Request $request, User $actor, ?Table $table = null): array
    {
        $unique = Rule::unique('tables', 'table_number')->where('outlet_id', $actor->outlet_id);

        if ($table !== null) {
            $unique->ignore($table);
        }

        return $request->validate([
            'table_number' => ['required', 'string', 'max:16', $unique],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function token(): string
    {
        return bin2hex(random_bytes(32));
    }
}
