<?php

declare(strict_types=1);

namespace App\Domain\Product\ValueObjects;

use App\Domain\Product\Exceptions\InvalidPriceException;

final class Price
{
    private function __construct(public readonly int $cents) {}

    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new InvalidPriceException('Price cannot be negative.');
        }

        return new self($cents);
    }

    public static function fromFloat(float $amount): self
    {
        if ($amount < 0) {
            throw new InvalidPriceException('Price cannot be negative.');
        }

        return new self((int) round($amount * 100));
    }

    public function toFloat(): float
    {
        return $this->cents / 100;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }
}
