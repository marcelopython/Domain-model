<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Product\AddVariation;
use App\Application\Product\AddVariationStock;
use App\Application\Product\CreateProduct;
use App\Application\Product\DTO\AddVariationInput;
use App\Application\Product\DTO\CreateProductInput;
use App\Application\Product\DTO\VariationStockMovementInput;
use App\Application\Product\ListVariations;
use App\Application\Product\RemoveVariation;
use App\Application\Product\RemoveVariationStock;
use App\Domain\Product\Exceptions\DuplicateVariationException;
use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Exceptions\ProductNotFoundException;
use App\Domain\Product\Exceptions\VariationNotFoundException;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProductRepository;

final class AddVariationTest extends TestCase
{
    public function test_it_adds_a_variation_to_existing_product(): void
    {
        $repo = new InMemoryProductRepository();
        $product = (new CreateProduct($repo))->execute(
            new CreateProductInput('Camisa', 'CM-BASE', 9990, 0),
        );

        $updated = (new AddVariation($repo))->execute(
            new AddVariationInput($product->id(), 'CM-RED-P', 'Red', 'P', 9990, 7),
        );

        $this->assertTrue($updated->hasVariations());
        $variation = $updated->variations()[0];
        $this->assertSame('CM-RED-P', (string) $variation->sku());
        $this->assertSame('Red', $variation->attributes()->color?->value);
        $this->assertSame('P', $variation->attributes()->size?->value);
        $this->assertSame(7, $variation->stock()->quantity);
    }

    public function test_it_blocks_duplicate_attributes(): void
    {
        $repo = new InMemoryProductRepository();
        $product = (new CreateProduct($repo))->execute(
            new CreateProductInput('Camisa', 'CM-BASE2', 9990, 0),
        );
        $useCase = new AddVariation($repo);
        $useCase->execute(new AddVariationInput($product->id(), 'CM-A', 'Red', 'P', 9990));

        $this->expectException(DuplicateVariationException::class);
        $useCase->execute(new AddVariationInput($product->id(), 'CM-B', 'red', 'p', 9990));
    }

    public function test_it_throws_when_product_missing(): void
    {
        $this->expectException(ProductNotFoundException::class);
        (new AddVariation(new InMemoryProductRepository()))->execute(
            new AddVariationInput(999, 'X-1', 'Red', null, 100),
        );
    }

    public function test_add_and_remove_variation_stock(): void
    {
        $repo = new InMemoryProductRepository();
        $product = (new CreateProduct($repo))->execute(
            new CreateProductInput('Camisa', 'CM-S', 9990, 0),
        );
        (new AddVariation($repo))->execute(
            new AddVariationInput($product->id(), 'CM-RED-M', 'Red', 'M', 9990, 4),
        );
        $variationId = $repo->findById($product->id())->variations()[0]->id();

        (new AddVariationStock($repo))->execute(
            new VariationStockMovementInput($product->id(), $variationId, 6),
        );
        $afterAdd = $repo->findById($product->id())->findVariation($variationId);
        $this->assertSame(10, $afterAdd->stock()->quantity);

        (new RemoveVariationStock($repo))->execute(
            new VariationStockMovementInput($product->id(), $variationId, 3),
        );
        $afterRemove = $repo->findById($product->id())->findVariation($variationId);
        $this->assertSame(7, $afterRemove->stock()->quantity);
    }

    public function test_remove_variation_stock_blocks_negative(): void
    {
        $repo = new InMemoryProductRepository();
        $product = (new CreateProduct($repo))->execute(
            new CreateProductInput('Camisa', 'CM-S2', 9990, 0),
        );
        (new AddVariation($repo))->execute(
            new AddVariationInput($product->id(), 'CM-RED-G', 'Red', 'G', 9990, 1),
        );
        $vid = $repo->findById($product->id())->variations()[0]->id();

        $this->expectException(InsufficientStockException::class);
        (new RemoveVariationStock($repo))->execute(
            new VariationStockMovementInput($product->id(), $vid, 5),
        );
    }

    public function test_list_and_remove_variation(): void
    {
        $repo = new InMemoryProductRepository();
        $product = (new CreateProduct($repo))->execute(
            new CreateProductInput('Camisa', 'CM-LR', 9990, 0),
        );
        $add = new AddVariation($repo);
        $add->execute(new AddVariationInput($product->id(), 'CM-A', 'Red', 'P', 9990, 1));
        $add->execute(new AddVariationInput($product->id(), 'CM-B', 'Blue', 'M', 9990, 2));

        $list = (new ListVariations($repo))->execute($product->id());
        $this->assertCount(2, $list);

        (new RemoveVariation($repo))->execute($product->id(), $list[0]->id());
        $this->assertCount(1, (new ListVariations($repo))->execute($product->id()));
    }

    public function test_remove_unknown_variation_throws(): void
    {
        $repo = new InMemoryProductRepository();
        $product = (new CreateProduct($repo))->execute(
            new CreateProductInput('Camisa', 'CM-U', 9990, 0),
        );

        $this->expectException(VariationNotFoundException::class);
        (new RemoveVariation($repo))->execute($product->id(), 9999);
    }
}
