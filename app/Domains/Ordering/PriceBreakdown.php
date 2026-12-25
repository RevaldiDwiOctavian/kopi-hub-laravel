<?php

namespace App\Domains\Ordering;

use App\Support\Money;
use App\Support\Rounding;

final readonly class PriceBreakdown
{
    private function __construct(
        public Money $subtotal,
        public Money $serviceCharge,
        public Money $tax,
        public Money $roundingAdjustment,
        public Money $total,
    ) {}

    public static function calculate(
        Money $subtotal,
        int $serviceChargeBps,
        int $taxRateBps,
        bool $includeServiceInTaxBase,
        Rounding $rounding,
    ): self {
        $serviceCharge = $subtotal->atBasisPoints($serviceChargeBps);
        $subtotalWithService = $subtotal->plus($serviceCharge);
        $taxBase = $includeServiceInTaxBase ? $subtotalWithService : $subtotal;
        $tax = $taxBase->atBasisPoints($taxRateBps);
        $unrounded = $subtotalWithService->plus($tax);
        $adjustment = $rounding->adjustment($unrounded);

        return new self($subtotal, $serviceCharge, $tax, $adjustment, $unrounded->plus($adjustment));
    }
}
