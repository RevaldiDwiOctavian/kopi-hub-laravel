<?php

namespace App\Http\Controllers;

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ItemAvailabilityChecker;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\Product;
use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditLog;
use App\Domains\Identity\AuditWriter;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\OutletPricingVersion;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\Rounding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OutletController extends Controller
{
    public function workspace(Request $request, ItemAvailabilityChecker $checker, string $panel = 'service'): Response
    {
        [$actor, $outlet] = $this->context($request);
        $manager = Gate::allows('manage', $outlet);

        if ($request->routeIs('manager.*')) {
            Gate::authorize('manage', $outlet);
        }

        $products = Product::query()->where('outlet_id', $outlet->getKey())
            ->with(['category', 'modifierGroups.options'])->orderBy('name')->get();
        $products->each(function (Product $product) use ($checker): void {
            $product->setAttribute('can_be_ordered', $checker->allows($product));
        });

        return Inertia::render('OutletWorkspace', [
            'outlet' => $outlet->only(['name', 'timezone', 'is_service_open', 'service_paused_reason',
                'tax_rate_bps', 'service_charge_bps', 'tax_includes_service', 'rounding_mode', 'pricing_config_version',
                'pay_later_enabled', 'pay_later_max_amount', 'pay_later_max_active_per_session']),
            'manager' => $manager,
            'outletId' => $outlet->getKey(),
            'initialPanel' => $panel,
            'canOperatePos' => Gate::allows('operatePos', $outlet),
            'canOperateBar' => Gate::allows('operateBar', $outlet),
            'canDeliver' => Gate::allows('deliver', $outlet),
            'staff' => $manager
                ? User::query()->where('outlet_id', $actor->outlet_id)->orderBy('name')
                    ->get(['public_id', 'name', 'email', 'role', 'is_active', 'can_deliver'])
                : [],
            'tables' => Gate::allows('operatePos', $outlet)
                ? $outlet->tables()->orderBy('table_number')->get(['public_id', 'table_number', 'is_active', 'qr_version'])
                : [],
            'categories' => $manager ? Category::query()->where('outlet_id', $actor->outlet_id)->orderBy('sort_order')->get() : [],
            'groups' => ModifierGroup::query()->where('outlet_id', $actor->outlet_id)->with('options')->orderBy('sort_order')->get(),
            'products' => $products,
            'approvals' => $manager ? ApprovalRequest::query()->where('outlet_id', $actor->outlet_id)
                ->with('order:id,short_code')->orderByRaw("CASE WHEN status = 'PENDING' THEN 0 ELSE 1 END")
                ->orderByDesc('id')->limit(100)->get()
                ->map(fn (ApprovalRequest $approval) => [
                    ...$approval->only(['public_id', 'request_type', 'status', 'reason', 'decision_note']),
                    'order_code' => $approval->order?->getAttribute('short_code'),
                    'cancellation_items' => $approval->payload['cancellation_items'] ?? $approval->payload['remake_items'] ?? [],
                    'cancellation_outcome' => $approval->payload['cancellation_outcome'] ?? null,
                    'refund_amount' => $approval->request_type === 'REFUND' ? ($approval->payload['amount'] ?? null) : ($approval->payload['refund_proposed_amount'] ?? null),
                    'refund_evidence' => $approval->request_type === 'REFUND' ? ($approval->payload['evidence'] ?? null) : null,
                    'can_decide' => $approval->getAttribute('status') === 'PENDING' && Gate::allows('decide', $approval),
                ]) : [],
            'audit' => $manager ? AuditLog::query()->where('outlet_id', $actor->outlet_id)
                ->with('actor:id,name')->orderByDesc('id')->limit(100)
                ->get(['id', 'actor_user_id', 'action', 'subject_type', 'reason', 'correlation_id', 'created_at'])
                ->map(fn (AuditLog $event) => [
                    ...$event->only(['id', 'action', 'subject_type', 'reason', 'correlation_id', 'created_at']),
                    'actor_name' => $event->actor?->name,
                ]) : [],
        ]);
    }

    public function update(Request $request, AuditWriter $audit): RedirectResponse
    {
        [$actor, $outlet] = $this->context($request);
        Gate::authorize('manage', $outlet);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone'],
            'tax_rate_bps' => ['required', 'integer', 'between:0,10000'],
            'service_charge_bps' => ['required', 'integer', 'between:0,10000'],
            'tax_includes_service' => ['sometimes', 'required', 'boolean'],
            'rounding_mode' => ['required', Rule::enum(Rounding::class)],
            'pay_later_enabled' => ['required', 'boolean'],
            'pay_later_max_amount' => [Rule::requiredIf($request->boolean('pay_later_enabled')), 'nullable', 'integer', 'min:1'],
            'pay_later_max_active_per_session' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ]);

        DB::transaction(function () use ($actor, $outlet, $data, $audit): void {
            $locked = Outlet::query()->whereKey($outlet->getKey())->lockForUpdate()->firstOrFail();
            $previous = OutletPricingVersion::query()->where('outlet_id', $locked->getKey())->orderByDesc('version')->first();
            $locked->fill($data);
            $pricingFields = ['tax_rate_bps', 'service_charge_bps', 'tax_includes_service', 'rounding_mode'];
            $pricingChanged = $locked->isDirty($pricingFields);

            if ($previous === null || $pricingChanged) {
                $version = $previous === null ? 1 : ((int) $previous->getAttribute('version')) + 1;
                $locked->setAttribute('pricing_config_version', $version);
                OutletPricingVersion::query()->create([
                    'tax_rate_bps' => $locked->getAttribute('tax_rate_bps'),
                    'service_charge_bps' => $locked->getAttribute('service_charge_bps'),
                    'tax_includes_service' => $locked->getAttribute('tax_includes_service'),
                    'rounding_mode' => $locked->getAttribute('rounding_mode'),
                    'outlet_id' => $locked->getKey(),
                    'version' => $version,
                    'created_by' => $actor->id,
                    'effective_from' => now(),
                ]);
            }

            $changes = $locked->getDirty();
            $locked->save();

            if ($changes !== []) {
                $audit->record($actor, 'outlet.settings_updated', $locked, $changes);
                ScreenChanged::catalog((int) $outlet->getKey());
            }
        });

        return back();
    }

    public function serviceStatus(Request $request, AuditWriter $audit): RedirectResponse
    {
        [$actor, $outlet] = $this->context($request);
        Gate::authorize('operatePos', $outlet);
        $data = $request->validate([
            'is_service_open' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($actor, $outlet, $data, $audit): void {
            $locked = Outlet::query()->whereKey($outlet->getKey())->lockForUpdate()->firstOrFail();
            $locked->update([
                'is_service_open' => $data['is_service_open'],
                'service_paused_reason' => $data['is_service_open'] ? null : $data['reason'],
                'service_status_changed_by' => $actor->id,
                'service_status_changed_at' => now(),
            ]);
            $audit->record($actor, 'outlet.service_status_changed', $locked, ['is_service_open' => $locked->is_service_open], $data['reason']);
            ScreenChanged::catalog((int) $outlet->getKey());
        });

        return back();
    }

    /** @return array{User, Outlet} */
    private function context(Request $request): array
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return [$actor, $actor->outlet()->firstOrFail()];
    }
}
