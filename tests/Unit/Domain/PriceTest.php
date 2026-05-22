<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Product\Exceptions\InvalidPriceException;
use App\Domain\Product\ValueObjects\Price;
use PHPUnit\Framework\TestCase;

final class PriceTest extends TestCase
{
    public function test_it_stores_cents_as_int(): void
    {
        $price = Price::fromCents(1990);

        $this->assertSame(1990, $price->cents);
        $this->assertSame(19.9, $price->toFloat());
    }

    public function test_it_converts_float_to_cents(): void
    {
        $price = Price::fromFloat(19.99);

        $this->assertSame(1999, $price->cents);
    }

    public function test_it_rejects_negative_cents(): void
    {
        $this->expectException(InvalidPriceException::class);
        Price::fromCents(-1);
    }

    public function test_it_rejects_negative_float(): void
    {
        $this->expectException(InvalidPriceException::class);
        Price::fromFloat(-0.01);
    }
}
