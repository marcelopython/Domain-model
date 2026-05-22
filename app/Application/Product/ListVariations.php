<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Domain\Product\ProductRepository;
use App\Domain\Product\ProductVariation;

final class ListVariations
{
    public function __construct(private readonly ProductRepository $repository) {}

    /** @return ProductVariation[] */
    public function execute(int $productId): array
    {
        return $this->repository->findById($productId)->variations();
    }
}
