<?php

namespace App\Http\Controllers;

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\ModifierOption;
use App\Domains\Catalog\Product;
use App\Domains\Identity\AuditWriter;
use App\Events\ScreenChanged;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    /** @var array<string, class-string<Model>> */
    private const ENTITIES = [
        'categories' => Category::class,
        'products' => Product::class,
        'modifier-groups' => ModifierGroup::class,
        'modifier-options' => ModifierOption::class,
    ];

    public function save(Request $request, string $entity, AuditWriter $audit, ?int $id = null): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize('manage', $actor->outlet()->firstOrFail());
        $model = self::ENTITIES[$entity] ?? abort(404);
        $data = $request->validate($this->rules($entity, $actor->outlet_id, $request->boolean('is_required')));

        DB::transaction(function () use ($actor, $entity, $model, $id, $data, $audit): void {
            $actor->outlet()->lockForUpdate()->firstOrFail();
            $query = $model::query()->where('outlet_id', $actor->outlet_id);
            $record = $id === null ? new $model : $query->lockForUpdate()->findOrFail($id);
            $record->fill([...Arr::except($data, ['modifier_group_ids']), 'outlet_id' => $actor->outlet_id]);

            if ($record instanceof Product) {
                $record->setAttribute('updated_by', $actor->id);
            }

            $record->save();

            if ($record instanceof Product) {
                $record->modifierGroups()->sync($data['modifier_group_ids'] ?? []);
            }

            $audit->record($actor, 'catalog.'.($id === null ? 'created' : 'updated'), $record, ['entity' => $entity]);
            ScreenChanged::catalog((int) $actor->outlet_id);
        });

        return back();
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(string $entity, int $outletId, bool $required): array
    {
        $name = ['name' => ['required', 'string', 'max:120']];
        $active = ['is_active' => ['required', 'boolean']];
        $sort = ['sort_order' => ['required', 'integer', 'between:0,2147483647']];
        $scoped = fn (string $table) => Rule::exists($table, 'id')->where('outlet_id', $outletId);

        return $name + match ($entity) {
            'categories' => $active + $sort,
            'products' => $active + [
                'category_id' => ['required', 'integer', $scoped('categories')],
                'description' => ['nullable', 'string', 'max:500'],
                'base_price' => ['required', 'integer', 'min:0'],
                'modifier_group_ids' => ['sometimes', 'array', 'max:100'],
                'modifier_group_ids.*' => ['integer', 'distinct', $scoped('modifier_groups')],
            ],
            'modifier-groups' => $sort + [
                'is_required' => ['required', 'boolean'],
                'min_select' => ['required', 'integer', 'between:0,100', Rule::when($required, ['min:1'], ['max:0'])],
                'max_select' => ['required', 'integer', 'between:1,100', 'gte:min_select'],
            ],
            'modifier-options' => $active + $sort + [
                'modifier_group_id' => ['required', 'integer', $scoped('modifier_groups')],
                'price_delta' => ['required', 'integer'],
            ],
            default => abort(404),
        };
    }
}
