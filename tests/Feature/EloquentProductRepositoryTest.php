<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Product\Exceptions\ProductNotFoundException;
use App\Domain\Product\Product;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use App\Infrastructure\Persistence\Eloquent\EloquentProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EloquentProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_save_assigns_id_and_persists(): void
    {
        $repo = new EloquentProductRepository();

        $product = Product::create(
            'Monitor',
            Sku::fromString('MN-1'),
            Price::fromCents(150000),
            Stock::of(4),
        );
        $saved = $repo->save($product);

        $this->assertNotNull($saved->id());
        $this->assertDatabaseHas('products', [
            'id' => $saved->id(),
            'sku' => 'MN-1',
            'price_cents' => 150000,
            'stock' => 4,
        ]);
    }

    public function test_round_trip_preserves_state(): void
    {
        $repo = new EloquentProductRepository();
        $saved = $repo->save(Product::create(
            'Headset',
            Sku::fromString('HS-1'),
            Price::fromCents(29999),
            Stock::of(7),
        ));

        $reloaded = $repo->findById($saved->id());

        $this->assertSame('Headset', $reloaded->name());
        $this->assertSame('HS-1', (string) $reloaded->sku());
        $this->assertSame(29999, $reloaded->price()->cents);
        $this->assertSame(7, $reloaded->stock()->quantity);
    }

    public function test_update_persists_stock_changes(): void
    {
        $repo = new EloquentProductRepository();
        $saved = $repo->save(Product::create(
            'Teclado',
            Sku::fromString('TC-1'),
            Price::fromCents(45000),
            Stock::of(2),
        ));

        $saved->addStock(8);
        $repo->save($saved);

        $this->assertDatabaseHas('products', ['id' => $saved->id(), 'stock' => 10]);
    }

    public function test_find_by_id_throws_when_missing(): void
    {
        $this->expectException(ProductNotFoundException::class);
        (new EloquentProductRepository())->findById(9999);
    }

    public function test_find_by_sku_returns_null_when_missing(): void
    {
        $repo = new EloquentProductRepository();

        $this->assertNull($repo->findBySku(Sku::fromString('NONE-1')));
    }
}
