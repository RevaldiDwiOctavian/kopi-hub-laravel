<?php

namespace App\Domains\Catalog;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuestMenu
{
    public function __construct(private readonly ItemAvailabilityChecker $availability) {}

    /** @return list<array<string, mixed>> */
    public function forOutlet(int $outletId): array
    {
        $categories = Category::query()->where('outlet_id', $outletId)->where('is_active', true)
            ->whereHas('products', fn ($query) => $query->where('is_active', true))
            ->with(['products' => function (HasMany $products) use ($outletId): void {
                $products->where('is_active', true)->orderBy('name')->orderBy('id')
                    ->with(['modifierGroups' => function (BelongsToMany $groups) use ($outletId): void {
                        $groups->where('modifier_groups.outlet_id', $outletId)->orderByPivot('sort_order')
                            ->orderBy('modifier_groups.id')->with('options');
                    }]);
            }])->orderBy('sort_order')->orderBy('id')->get();

        return array_values($categories->map(function (Category $category): array {
            return [
                'id' => (string) $category->getKey(),
                'name' => $category->getAttribute('name'),
                'products' => $category->products->map(function (Product $product) use ($category): array {
                    $product->setRelation('category', $category);

                    return [
                        'id' => $product->getAttribute('public_id'),
                        'name' => $product->getAttribute('name'),
                        'description' => $product->getAttribute('description'),
                        'basePrice' => (int) $product->getAttribute('base_price'),
                        'available' => $this->availability->allows($product),
                        'groups' => $product->modifierGroups->map(fn (ModifierGroup $group) => [
                            'id' => (string) $group->getKey(),
                            'name' => $group->getAttribute('name'),
                            'min' => $group->min_select,
                            'max' => $group->max_select,
                            'options' => $group->options->where('is_active', true)->sortBy(['sort_order', 'id'])
                                ->values()->map(fn (ModifierOption $option) => [
                                    'id' => (string) $option->getKey(),
                                    'name' => $option->getAttribute('name'),
                                    'priceDelta' => (int) $option->getAttribute('price_delta'),
                                    'available' => $option->is_available,
                                ])->all(),
                        ])->values()->all(),
                    ];
                })->values()->all(),
            ];
        })->all());
    }
}
