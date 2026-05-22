<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Product;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    public function test_it_creates_a_product_without_id(): void
    {
        $product = $this->makeProduct();

        $this->assertNull($product->id());
        $this->assertSame('Notebook', $product->name());
        $this->assertSame('NB-001', (string) $product->sku());
        $this->assertSame(450000, $product->price()->cents);
        $this->assertSame(10, $product->stock()->quantity);
    }

    public function test_it_adds_stock(): void
    {
        $product = $this->makeProduct();
        $product->addStock(5);

        $this->assertSame(15, $product->stock()->quantity);
    }

    public function test_it_removes_stock(): void
    {
        $product = $this->makeProduct();
        $product->removeStock(4);

        $this->assertSame(6, $product->stock()->quantity);
    }

    public function test_it_blocks_removing_more_than_available(): void
    {
        $product = $this->makeProduct();

        $this->expectException(InsufficientStockException::class);
        $product->removeStock(999);
    }

    public function test_it_renames(): void
    {
        $product = $this->makeProduct();
        $product->rename('Notebook Pro');

        $this->assertSame('Notebook Pro', $product->name());
    }

    public function test_it_rejects_empty_name_on_create(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Product::create('   ', Sku::fromString('NB-001'), Price::fromCents(100), Stock::empty());
    }

    public function test_it_changes_price(): void
    {
        $product = $this->makeProduct();
        $product->changePrice(Price::fromCents(500000));

        $this->assertSame(500000, $product->price()->cents);
    }

    public function test_assign_id_cannot_be_called_twice(): void
    {
        $product = $this->makeProduct();
        $product->assignId(1);

        $this->expectException(\LogicException::class);
        $product->assignId(2);
    }

    private function makeProduct(): Product
    {
        return Product::create(
            'Notebook',
            Sku::fromString('NB-001'),
            Price::fromCents(450000),
            Stock::of(10),
        );
    }
}
