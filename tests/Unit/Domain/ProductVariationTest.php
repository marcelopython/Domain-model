<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Product\Exceptions\DuplicateVariationException;
use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Exceptions\VariationNotFoundException;
use App\Domain\Product\Product;
use App\Domain\Product\ProductVariation;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use App\Domain\Product\ValueObjects\VariationAttributes;
use PHPUnit\Framework\TestCase;

final class ProductVariationTest extends TestCase
{
    public function test_product_starts_without_variations(): void
    {
        $product = $this->makeProduct();

        $this->assertFalse($product->hasVariations());
        $this->assertSame([], $product->variations());
    }

    public function test_adding_variation_appends_it(): void
    {
        $product = $this->makeProduct();
        $product->addVariation($this->makeVariation('TS-RED-P', 'Red', 'P', stock: 4));

        $this->assertTrue($product->hasVariations());
        $this->assertCount(1, $product->variations());
    }

    public function test_duplicate_attributes_are_rejected(): void
    {
        $product = $this->makeProduct();
        $product->addVariation($this->makeVariation('TS-RED-P-1', 'Red', 'P'));

        $this->expectException(DuplicateVariationException::class);
        $product->addVariation($this->makeVariation('TS-RED-P-2', 'red', 'p'));
    }

    public function test_duplicate_sku_within_product_is_rejected(): void
    {
        $product = $this->makeProduct();
        $product->addVariation($this->makeVariation('TS-X1', 'Red', 'P'));

        $this->expectException(DuplicateVariationException::class);
        $product->addVariation($this->makeVariation('TS-X1', 'Blue', 'M'));
    }

    public function test_total_stock_sums_variations(): void
    {
        $product = $this->makeProduct(baseStock: 0);
        $v1 = $this->makeVariation('TS-A', 'Red', 'P', stock: 3);
        $v2 = $this->makeVariation('TS-B', 'Blue', 'M', stock: 5);
        $product->addVariation($v1);
        $product->addVariation($v2);
        $v1->assignId(1);
        $v2->assignId(2);

        $this->assertSame(8, $product->totalStock());
    }

    public function test_variation_stock_operations(): void
    {
        $variation = $this->makeVariation('TS-A', 'Red', 'P', stock: 10);
        $variation->addStock(5);
        $variation->removeStock(3);

        $this->assertSame(12, $variation->stock()->quantity);
    }

    public function test_variation_blocks_negative_stock(): void
    {
        $variation = $this->makeVariation('TS-A', 'Red', 'P', stock: 2);

        $this->expectException(InsufficientStockException::class);
        $variation->removeStock(5);
    }

    public function test_find_variation_throws_when_missing(): void
    {
        $product = $this->makeProduct();

        $this->expectException(VariationNotFoundException::class);
        $product->findVariation(123);
    }

    public function test_remove_variation_drops_it(): void
    {
        $product = $this->makeProduct();
        $v = $this->makeVariation('TS-A', 'Red', 'P');
        $product->addVariation($v);
        $v->assignId(42);

        $product->removeVariation(42);

        $this->assertSame([], $product->variations());
    }

    private function makeProduct(int $baseStock = 1): Product
    {
        return Product::create(
            'T-Shirt',
            Sku::fromString('TS-BASE'),
            Price::fromCents(9990),
            Stock::of($baseStock),
        );
    }

    private function makeVariation(string $sku, ?string $color, ?string $size, int $stock = 0): ProductVariation
    {
        return ProductVariation::create(
            sku: Sku::fromString($sku),
            attributes: VariationAttributes::fromStrings($color, $size),
            price: Price::fromCents(9990),
            stock: Stock::of($stock),
        );
    }
}
