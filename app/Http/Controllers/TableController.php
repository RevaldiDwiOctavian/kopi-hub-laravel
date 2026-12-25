<?php

namespace App\Http\Controllers;

use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\GuestSession;
use App\Domains\Outlet\Table;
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
                $this->endSessions($locked, $actor, 'STAFF_CLEARED_TABLE');
            }

            $audit->record($actor, 'table.updated', $locked, $locked->only(['table_number', 'is_active']));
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
            $this->endSessions($locked, $actor, 'QR_ROTATED');
            $audit->record($actor, 'table.qr_rotated', $locked, $locked->only(['qr_version']));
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

    public function scan(Request $request, string $qrToken): Response
    {
        $table = Table::query()->where('qr_token', $qrToken)->where('is_active', true)->firstOrFail();

        $response = Inertia::render('TableLanding', [
            'tableNumber' => $table->getAttribute('table_number'),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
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

    private function endSessions(Table $table, User $actor, string $reason): void
    {
        GuestSession::query()->where('table_id', $table->getKey())
            ->where('status', 'ACTIVE')->update([
                'status' => 'ENDED',
                'end_reason' => $reason,
                'ended_at' => now(),
                'ended_by_user_id' => $actor->id,
            ]);
    }
}
