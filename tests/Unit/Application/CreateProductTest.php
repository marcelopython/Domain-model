<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Product\CreateProduct;
use App\Application\Product\DTO\CreateProductInput;
use App\Domain\Product\Exceptions\InvalidSkuException;
use App\Domain\Product\Exceptions\SkuAlreadyExistsException;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProductRepository;

final class CreateProductTest extends TestCase
{
    public function test_it_persists_a_new_product_with_id(): void
    {
        $repo = new InMemoryProductRepository();
        $useCase = new CreateProduct($repo);

        $product = $useCase->execute(new CreateProductInput(
            name: 'Mouse',
            sku: 'MS-001',
            priceInCents: 9990,
            initialStock: 50,
        ));

        $this->assertNotNull($product->id());
        $this->assertSame('MS-001', (string) $product->sku());
        $this->assertSame(9990, $product->price()->cents);
        $this->assertSame(50, $product->stock()->quantity);
        $this->assertCount(1, $repo->all());
    }

    public function test_it_blocks_duplicate_sku(): void
    {
        $repo = new InMemoryProductRepository();
        $useCase = new CreateProduct($repo);
        $useCase->execute(new CreateProductInput('A', 'DUP-1', 100));

        $this->expectException(SkuAlreadyExistsException::class);
        $useCase->execute(new CreateProductInput('B', 'dup-1', 200));
    }

    public function test_it_propagates_invalid_sku_from_domain(): void
    {
        $useCase = new CreateProduct(new InMemoryProductRepository());

        $this->expectException(InvalidSkuException::class);
        $useCase->execute(new CreateProductInput('X', 'a', 100));
    }
}
