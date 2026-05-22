<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;

final class RemoveVariation
{
    public function __construct(private readonly ProductRepository $repository) {}

    public function execute(int $productId, int $variationId): Product
    {
        $product = $this->repository->findById($productId);
        $product->removeVariation($variationId);

        return $this->repository->save($product);
    }
}
