<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Product\Exceptions\ProductNotFoundException;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;
use App\Domain\Product\ValueObjects\Sku;

final class InMemoryProductRepository implements ProductRepository
{
    /** @var array<int, Product> */
    private array $items = [];

    private int $productSequence = 0;

    private int $variationSequence = 0;

    public function save(Product $product): Product
    {
        if ($product->id() === null) {
            $product->assignId(++$this->productSequence);
        }

        foreach ($product->variations() as $variation) {
            if ($variation->id() === null) {
                $variation->assignId(++$this->variationSequence);
            }
        }

        $this->items[$product->id()] = $product;
        return $product;
    }

    public function findById(int $id): Product
    {
        if (! isset($this->items[$id])) {
            throw ProductNotFoundException::withId($id);
        }
        return $this->items[$id];
    }

    public function findBySku(Sku $sku): ?Product
    {
        foreach ($this->items as $product) {
            if ($product->sku()->equals($sku)) {
                return $product;
            }
        }
        return null;
    }

    /** @return Product[] */
    public function all(): array
    {
        return array_values($this->items);
    }

    public function delete(Product $product): void
    {
        if ($product->id() !== null) {
            unset($this->items[$product->id()]);
        }
    }
}
