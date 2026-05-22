<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class VariationHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_variation_flow(): void
    {
        $productId = $this->createProduct('Camiseta', 'CT-1', 5990);

        $created = $this->postJson("/api/products/{$productId}/variations", [
            'sku' => 'CT-1-RED-P',
            'color' => 'Red',
            'size' => 'P',
            'price_cents' => 5990,
            'initial_stock' => 10,
        ])->assertCreated()
          ->assertJsonPath('data.color', 'Red')
          ->assertJsonPath('data.size', 'P')
          ->assertJsonPath('data.stock', 10);

        $variationId = $created->json('data.id');

        $this->postJson("/api/products/{$productId}/variations/{$variationId}/stock/add", ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('data.stock', 14);

        $this->postJson("/api/products/{$productId}/variations/{$variationId}/stock/remove", ['quantity' => 6])
            ->assertOk()
            ->assertJsonPath('data.stock', 8);

        $this->getJson("/api/products/{$productId}")
            ->assertOk()
            ->assertJsonPath('data.has_variations', true)
            ->assertJsonPath('data.total_stock', 8)
            ->assertJsonCount(1, 'data.variations');

        $this->deleteJson("/api/products/{$productId}/variations/{$variationId}")
            ->assertNoContent();

        $this->getJson("/api/products/{$productId}/variations")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_duplicate_attributes_returns_409(): void
    {
        $productId = $this->createProduct('Camiseta', 'CT-2', 5990);
        $payload = ['sku' => 'CT-2-X1', 'color' => 'Blue', 'size' => 'M', 'price_cents' => 5990];
        $this->postJson("/api/products/{$productId}/variations", $payload)->assertCreated();

        $this->postJson("/api/products/{$productId}/variations", [
            'sku' => 'CT-2-X2', 'color' => 'BLUE', 'size' => 'm', 'price_cents' => 5990,
        ])->assertStatus(409);
    }

    public function test_variation_without_attributes_returns_422(): void
    {
        $productId = $this->createProduct('Camiseta', 'CT-3', 5990);

        $this->postJson("/api/products/{$productId}/variations", [
            'sku' => 'CT-3-NOPE', 'price_cents' => 5990,
        ])->assertStatus(422);
    }

    public function test_remove_variation_stock_below_zero_returns_422(): void
    {
        $productId = $this->createProduct('Camiseta', 'CT-4', 5990);
        $variationId = $this->postJson("/api/products/{$productId}/variations", [
            'sku' => 'CT-4-A', 'color' => 'Red', 'size' => 'M', 'price_cents' => 5990, 'initial_stock' => 1,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/products/{$productId}/variations/{$variationId}/stock/remove", ['quantity' => 5])
            ->assertStatus(422);
    }

    public function test_stock_on_unknown_variation_returns_404(): void
    {
        $productId = $this->createProduct('Camiseta', 'CT-5', 5990);

        $this->postJson("/api/products/{$productId}/variations/9999/stock/add", ['quantity' => 1])
            ->assertStatus(404);
    }

    private function createProduct(string $name, string $sku, int $priceCents): int
    {
        return $this->postJson('/api/products', [
            'name' => $name,
            'sku' => $sku,
            'price_cents' => $priceCents,
        ])->assertCreated()->json('data.id');
    }
}
