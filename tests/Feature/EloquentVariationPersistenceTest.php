<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Product\Product;
use App\Domain\Product\ProductVariation;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use App\Domain\Product\ValueObjects\VariationAttributes;
use App\Infrastructure\Persistence\Eloquent\EloquentProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EloquentVariationPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_save_persists_product_with_variations(): void
    {
        $repo = new EloquentProductRepository();

        $product = Product::create('Tênis', Sku::fromString('TN-1'), Price::fromCents(29990), Stock::empty());
        $product = $repo->save($product);

        $product->addVariation(ProductVariation::create(
            Sku::fromString('TN-1-BLK-40'),
            VariationAttributes::fromStrings('Black', '40'),
            Price::fromCents(29990),
            Stock::of(3),
        ));
        $product->addVariation(ProductVariation::create(
            Sku::fromString('TN-1-WHT-41'),
            VariationAttributes::fromStrings('White', '41'),
            Price::fromCents(30990),
            Stock::of(5),
        ));

        $repo->save($product);

        $this->assertDatabaseCount('product_variations', 2);
        $this->assertDatabaseHas('product_variations', [
            'product_id' => $product->id(),
            'sku' => 'TN-1-BLK-40',
            'color' => 'Black',
            'size' => '40',
            'stock' => 3,
        ]);
    }

    public function test_round_trip_loads_variations(): void
    {
        $repo = new EloquentProductRepository();
        $product = $repo->save(Product::create('Tênis', Sku::fromString('TN-2'), Price::fromCents(29990), Stock::empty()));
        $product->addVariation(ProductVariation::create(
            Sku::fromString('TN-2-BLU-42'),
            VariationAttributes::fromStrings('Blue', '42'),
            Price::fromCents(29990),
            Stock::of(6),
        ));
        $repo->save($product);

        $reloaded = $repo->findById($product->id());

        $this->assertCount(1, $reloaded->variations());
        $variation = $reloaded->variations()[0];
        $this->assertSame('TN-2-BLU-42', (string) $variation->sku());
        $this->assertSame('Blue', $variation->attributes()->color?->value);
        $this->assertSame('42', $variation->attributes()->size?->value);
        $this->assertSame(6, $variation->stock()->quantity);
    }

    public function test_save_diffs_and_deletes_removed_variations(): void
    {
        $repo = new EloquentProductRepository();
        $product = $repo->save(Product::create('Tênis', Sku::fromString('TN-3'), Price::fromCents(29990), Stock::empty()));
        $product->addVariation(ProductVariation::create(
            Sku::fromString('TN-3-A'),
            VariationAttributes::fromStrings('Red', 'P'),
            Price::fromCents(29990),
            Stock::of(1),
        ));
        $product->addVariation(ProductVariation::create(
            Sku::fromString('TN-3-B'),
            VariationAttributes::fromStrings('Red', 'M'),
            Price::fromCents(29990),
            Stock::of(2),
        ));
        $repo->save($product);

        $reloaded = $repo->findById($product->id());
        $firstVariationId = $reloaded->variations()[0]->id();
        $reloaded->removeVariation($firstVariationId);
        $repo->save($reloaded);

        $this->assertDatabaseCount('product_variations', 1);
        $this->assertDatabaseMissing('product_variations', ['id' => $firstVariationId]);
    }

    public function test_save_updates_existing_variation_stock(): void
    {
        $repo = new EloquentProductRepository();
        $product = $repo->save(Product::create('Tênis', Sku::fromString('TN-4'), Price::fromCents(29990), Stock::empty()));
        $product->addVariation(ProductVariation::create(
            Sku::fromString('TN-4-A'),
            VariationAttributes::fromStrings('Green', '38'),
            Price::fromCents(29990),
            Stock::of(2),
        ));
        $repo->save($product);

        $reloaded = $repo->findById($product->id());
        $variation = $reloaded->variations()[0];
        $variation->addStock(8);
        $repo->save($reloaded);

        $this->assertDatabaseHas('product_variations', [
            'id' => $variation->id(),
            'stock' => 10,
        ]);
    }
}
