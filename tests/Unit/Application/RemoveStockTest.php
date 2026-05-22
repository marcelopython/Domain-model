<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Product\CreateProduct;
use App\Application\Product\DTO\CreateProductInput;
use App\Application\Product\DTO\StockMovementInput;
use App\Application\Product\RemoveStock;
use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Exceptions\ProductNotFoundException;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProductRepository;

final class RemoveStockTest extends TestCase
{
    public function test_it_decreases_stock(): void
    {
        $repo = new InMemoryProductRepository();
        $created = (new CreateProduct($repo))->execute(
            new CreateProductInput('Caneta', 'CN-1', 250, 20),
        );

        $updated = (new RemoveStock($repo))->execute(
            new StockMovementInput($created->id(), 8),
        );

        $this->assertSame(12, $updated->stock()->quantity);
        $this->assertSame(12, $repo->findById($created->id())->stock()->quantity);
    }

    public function test_it_blocks_negative_balance(): void
    {
        $repo = new InMemoryProductRepository();
        $created = (new CreateProduct($repo))->execute(
            new CreateProductInput('Lapis', 'LP-1', 100, 2),
        );

        $this->expectException(InsufficientStockException::class);
        (new RemoveStock($repo))->execute(
            new StockMovementInput($created->id(), 3),
        );
    }

    public function test_it_throws_when_product_not_found(): void
    {
        $useCase = new RemoveStock(new InMemoryProductRepository());

        $this->expectException(ProductNotFoundException::class);
        $useCase->execute(new StockMovementInput(999, 1));
    }
}
