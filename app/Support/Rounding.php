<?php

namespace App\Support;

use InvalidArgumentException;

enum Rounding: string
{
    case None = 'NONE';
    case NearestHundred = 'NEAREST_100';
    case DownHundred = 'DOWN_100';
    case UpHundred = 'UP_100';

    public function adjustment(Money $total): Money
    {
        if ($total->rupiah < 0) {
            throw new InvalidArgumentException('The payable total must be nonnegative.');
        }

        $remainder = $total->rupiah % 100;

        return new Money(match ($this) {
            self::None => 0,
            self::DownHundred => -$remainder,
            self::UpHundred => (100 - $remainder) % 100,
            self::NearestHundred => $remainder < 50 ? -$remainder : 100 - $remainder,
        });
    }
}
