<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_product_endpoint(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Webcam',
            'sku' => 'WC-001',
            'price_cents' => 19990,
            'initial_stock' => 5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'WC-001')
            ->assertJsonPath('data.stock', 5)
            ->assertJsonPath('data.price_cents', 19990);

        $this->assertDatabaseHas('products', ['sku' => 'WC-001']);
    }

    public function test_duplicate_sku_returns_409(): void
    {
        $payload = ['name' => 'A', 'sku' => 'DUP-9', 'price_cents' => 100];
        $this->postJson('/api/products', $payload)->assertCreated();

        $this->postJson('/api/products', $payload)
            ->assertStatus(409)
            ->assertJsonStructure(['error']);
    }

    public function test_add_and_remove_stock_endpoints(): void
    {
        $create = $this->postJson('/api/products', [
            'name' => 'Mousepad',
            'sku' => 'MP-1',
            'price_cents' => 5000,
            'initial_stock' => 10,
        ])->assertCreated();

        $id = $create->json('data.id');

        $this->postJson("/api/products/{$id}/stock/add", ['quantity' => 5])
            ->assertOk()
            ->assertJsonPath('data.stock', 15);

        $this->postJson("/api/products/{$id}/stock/remove", ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.stock', 12);
    }

    public function test_remove_stock_beyond_available_returns_422(): void
    {
        $create = $this->postJson('/api/products', [
            'name' => 'Pendrive',
            'sku' => 'PD-1',
            'price_cents' => 3000,
            'initial_stock' => 2,
        ])->assertCreated();
        $id = $create->json('data.id');

        $this->postJson("/api/products/{$id}/stock/remove", ['quantity' => 10])
            ->assertStatus(422)
            ->assertJsonStructure(['error']);
    }

    public function test_show_missing_product_returns_404(): void
    {
        $this->getJson('/api/products/9999')->assertStatus(404);
    }

    public function test_list_endpoint(): void
    {
        $this->postJson('/api/products', ['name' => 'A', 'sku' => 'AAA-1', 'price_cents' => 100])->assertCreated();
        $this->postJson('/api/products', ['name' => 'B', 'sku' => 'BBB-1', 'price_cents' => 200])->assertCreated();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
