<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Product\CreateProduct;
use App\Application\Product\DTO\CreateProductInput;
use App\Application\Product\FindProduct;
use App\Application\Product\ListProducts;
use App\Domain\Product\Exceptions\ProductNotFoundException;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProductRepository;

final class FindAndListProductTest extends TestCase
{
    public function test_find_returns_the_product(): void
    {
        $repo = new InMemoryProductRepository();
        $created = (new CreateProduct($repo))->execute(
            new CreateProductInput('Mesa', 'ME-1', 120000, 3),
        );

        $found = (new FindProduct($repo))->execute($created->id());

        $this->assertSame($created->id(), $found->id());
    }

    public function test_find_throws_when_missing(): void
    {
        $useCase = new FindProduct(new InMemoryProductRepository());

        $this->expectException(ProductNotFoundException::class);
        $useCase->execute(404);
    }

    public function test_list_returns_all(): void
    {
        $repo = new InMemoryProductRepository();
        $create = new CreateProduct($repo);
        $create->execute(new CreateProductInput('A', 'AA-1', 100, 1));
        $create->execute(new CreateProductInput('B', 'BB-1', 200, 2));

        $all = (new ListProducts($repo))->execute();

        $this->assertCount(2, $all);
    }
}
