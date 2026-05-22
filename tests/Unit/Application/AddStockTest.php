<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Product\AddStock;
use App\Application\Product\CreateProduct;
use App\Application\Product\DTO\CreateProductInput;
use App\Application\Product\DTO\StockMovementInput;
use App\Domain\Product\Exceptions\ProductNotFoundException;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProductRepository;

final class AddStockTest extends TestCase
{
    public function test_it_increases_stock_of_existing_product(): void
    {
        $repo = new InMemoryProductRepository();
        $created = (new CreateProduct($repo))->execute(
            new CreateProductInput('Cadeira', 'CAD-1', 49900, 5),
        );

        $updated = (new AddStock($repo))->execute(
            new StockMovementInput($created->id(), 7),
        );

        $this->assertSame(12, $updated->stock()->quantity);
        $this->assertSame(12, $repo->findById($created->id())->stock()->quantity);
    }

    public function test_it_throws_when_product_not_found(): void
    {
        $useCase = new AddStock(new InMemoryProductRepository());

        $this->expectException(ProductNotFoundException::class);
        $useCase->execute(new StockMovementInput(999, 1));
    }
}
