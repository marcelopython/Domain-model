<?php

declare(strict_types=1);

namespace App\Domain\Product\ValueObjects;

use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Exceptions\InvalidStockException;

final class Stock
{
    private function __construct(public readonly int $quantity) {}

    public static function of(int $quantity): self
    {
        if ($quantity < 0) {
            throw new InvalidStockException('Stock quantity cannot be negative.');
        }

        return new self($quantity);
    }

    public static function empty(): self
    {
        return new self(0);
    }

    public function increaseBy(int $amount): self
    {
        if ($amount <= 0) {
            throw new InvalidStockException('Amount to add must be positive.');
        }

        return new self($this->quantity + $amount);
    }

    public function decreaseBy(int $amount): self
    {
        if ($amount <= 0) {
            throw new InvalidStockException('Amount to remove must be positive.');
        }

        if ($amount > $this->quantity) {
            throw new InsufficientStockException(
                "Insufficient stock: requested {$amount}, available {$this->quantity}."
            );
        }

        return new self($this->quantity - $amount);
    }

    public function isEmpty(): bool
    {
        return $this->quantity === 0;
    }
}
