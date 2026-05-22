<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Exceptions\InvalidStockException;
use App\Domain\Product\ValueObjects\Stock;
use PHPUnit\Framework\TestCase;

final class StockTest extends TestCase
{
    public function test_it_creates_empty_stock(): void
    {
        $stock = Stock::empty();

        $this->assertSame(0, $stock->quantity);
        $this->assertTrue($stock->isEmpty());
    }

    public function test_it_rejects_negative_initial_stock(): void
    {
        $this->expectException(InvalidStockException::class);
        Stock::of(-1);
    }

    public function test_increase_returns_new_immutable_stock(): void
    {
        $stock = Stock::of(5);
        $increased = $stock->increaseBy(3);

        $this->assertSame(5, $stock->quantity, 'original stock must not mutate');
        $this->assertSame(8, $increased->quantity);
    }

    public function test_decrease_returns_new_stock(): void
    {
        $stock = Stock::of(5)->decreaseBy(2);

        $this->assertSame(3, $stock->quantity);
    }

    public function test_decrease_rejects_more_than_available(): void
    {
        $this->expectException(InsufficientStockException::class);
        Stock::of(2)->decreaseBy(5);
    }

    public function test_increase_rejects_zero_or_negative_amount(): void
    {
        $this->expectException(InvalidStockException::class);
        Stock::of(5)->increaseBy(0);
    }

    public function test_decrease_rejects_zero_or_negative_amount(): void
    {
        $this->expectException(InvalidStockException::class);
        Stock::of(5)->decreaseBy(0);
    }
}
