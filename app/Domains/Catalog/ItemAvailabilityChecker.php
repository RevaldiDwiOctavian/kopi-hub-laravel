<?php

namespace App\Domains\Catalog;

interface ItemAvailabilityChecker
{
    /** @param list<int>|null $optionIds */
    public function allows(Product $product, ?array $optionIds = null): bool;
}
