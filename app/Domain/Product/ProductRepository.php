<?php

declare(strict_types=1);

namespace App\Domain\Product;

use App\Domain\Product\ValueObjects\Sku;

interface ProductRepository
{
    public function save(Product $product): Product;

    public function findById(int $id): Product;

    public function findBySku(Sku $sku): ?Product;

    /** @return Product[] */
    public function all(): array;

    public function delete(Product $product): void;
}
