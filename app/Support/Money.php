<?php

namespace App\Support;

use InvalidArgumentException;
use OverflowException;

final readonly class Money
{
    public function __construct(public int $rupiah) {}

    public function plus(self $amount): self
    {
        return self::fromArithmetic($this->rupiah + $amount->rupiah);
    }

    public function times(int $quantity): self
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }

        return self::fromArithmetic($this->rupiah * $quantity);
    }

    public function atBasisPoints(int $rate): self
    {
        if ($this->rupiah < 0 || $rate < 0 || $rate > 10_000) {
            throw new InvalidArgumentException('A rate requires nonnegative money and 0–10000 basis points.');
        }

        $whole = intdiv($this->rupiah, 10_000) * $rate;
        $remainder = ($this->rupiah % 10_000) * $rate;

        return new self($whole + intdiv($remainder + 5_000, 10_000));
    }

    private static function fromArithmetic(int|float $amount): self
    {
        if (! is_int($amount)) {
            throw new OverflowException('The amount exceeds the integer Rupiah range.');
        }

        return new self($amount);
    }
}
