<?php

namespace App\Http\Controllers;

use App\Domains\Catalog\ModifierOption;
use App\Domains\Catalog\Product;
use App\Domains\Identity\AuditWriter;
use App\Events\ScreenChanged;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AvailabilityController extends Controller
{
    public function update(Request $request, AuditWriter $audit): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize($request->routeIs('kds.*') ? 'operateBar' : 'operatePos', $actor->outlet()->firstOrFail());

        $data = $request->validate([
            'kind' => ['required', Rule::in(['product', 'option'])],
            'id' => ['required', 'integer', 'min:1'],
            'is_available' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($actor, $data, $audit): void {
            $actor->outlet()->lockForUpdate()->firstOrFail();
            $model = $data['kind'] === 'product' ? Product::class : ModifierOption::class;
            $record = $model::query()->where('outlet_id', $actor->outlet_id)->whereKey($data['id'])->lockForUpdate()->firstOrFail();
            $record->setAttribute('is_available', $data['is_available']);

            if ($record->isDirty('is_available')) {
                if ($record instanceof Product) {
                    $record->setAttribute('updated_by', $actor->id);
                }

                $record->save();
                $audit->record($actor, 'catalog.availability_changed', $record, $record->only(['is_available']));
                ScreenChanged::catalog((int) $actor->outlet_id);
            }
        });

        return back();
    }
}
