<?php

namespace App\Domains\Catalog;

class ManualAvailabilityChecker implements ItemAvailabilityChecker
{
    /** @param list<int>|null $optionIds */
    public function allows(Product $product, ?array $optionIds = null): bool
    {
        $product->loadMissing(['category', 'modifierGroups.options']);

        if (! $product->is_active || ! $product->is_available || ! ($product->category->is_active ?? false)) {
            return false;
        }

        $remaining = $optionIds === null ? null : array_count_values($optionIds);

        foreach ($product->modifierGroups as $group) {
            $eligible = $group->options->filter(fn (ModifierOption $option) => $option->is_active && $option->is_available);
            $minimum = $group->min_select;

            if ($eligible->count() < $minimum) {
                return false;
            }

            if ($remaining !== null) {
                $selected = 0;

                foreach ($eligible as $option) {
                    $id = $option->getKey();
                    $quantity = $remaining[$id] ?? 0;

                    if ($quantity > 1) {
                        return false;
                    }

                    $selected += $quantity;
                    unset($remaining[$id]);
                }

                if ($selected < $minimum || $selected > $group->max_select) {
                    return false;
                }
            }
        }

        return $remaining === null || $remaining === [];
    }
}
