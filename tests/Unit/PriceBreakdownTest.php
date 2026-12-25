<?php

use App\Domains\Ordering\PriceBreakdown;
use App\Support\Money;
use App\Support\Rounding;

it('prices modifiers and quantities and calculates explicitly configured charges in integer Rupiah', function () {
    $subtotal = (new Money(30000))->plus(new Money(2500))->times(2)
        ->plus(new Money(15000));
    $price = PriceBreakdown::calculate($subtotal, 525, 1000, true, Rounding::NearestHundred);

    expect($price->subtotal->rupiah)->toBe(80000)
        ->and($price->serviceCharge->rupiah)->toBe(4200)
        ->and($price->tax->rupiah)->toBe(8420)
        ->and($price->roundingAdjustment->rupiah)->toBe(-20)
        ->and($price->total->rupiah)->toBe(92600);
});

it('can exclude service from the tax base', function () {
    $price = PriceBreakdown::calculate(new Money(80000), 525, 1000, false, Rounding::None);

    expect($price->tax->rupiah)->toBe(8000)
        ->and($price->total->rupiah)->toBe(92200);
});

it('reproduces the amounts in published cafe receipt examples', function (
    Money $subtotal,
    int $serviceChargeBps,
    bool $includeServiceInTaxBase,
    int $expectedServiceCharge,
    int $expectedTax,
    int $expectedTotal,
) {
    $price = PriceBreakdown::calculate($subtotal, $serviceChargeBps, 1000, $includeServiceInTaxBase, Rounding::None);

    expect($price->serviceCharge->rupiah)->toBe($expectedServiceCharge)
        ->and($price->tax->rupiah)->toBe($expectedTax)
        ->and($price->roundingAdjustment->rupiah)->toBe(0)
        ->and($price->total->rupiah)->toBe($expectedTotal);
})->with([
    'Safari Cafe receipt' => [
        (new Money(25000))->plus(new Money(35000)), 1000, false, 6000, 6000, 72000,
    ],
    'KasirPOS example' => [
        (new Money(22000))->times(2)->plus((new Money(28000))->times(2))->plus(new Money(20000)),
        500, true, 6000, 12600, 138600,
    ],
]);

it('rounds a payable total according to the configured mode', function (Rounding $mode, int $adjustment) {
    expect($mode->adjustment(new Money(35050))->rupiah)->toBe($adjustment);
})->with([
    [Rounding::None, 0],
    [Rounding::NearestHundred, 50],
    [Rounding::DownHundred, -50],
    [Rounding::UpHundred, 50],
]);

it('rejects an invalid rate or quantity', function () {
    expect(fn () => (new Money(35000))->atBasisPoints(10001))->toThrow(InvalidArgumentException::class)
        ->and(fn () => (new Money(35000))->times(0))->toThrow(InvalidArgumentException::class);
});
