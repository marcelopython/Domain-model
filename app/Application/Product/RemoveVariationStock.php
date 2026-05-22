<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Application\Product\DTO\VariationStockMovementInput;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;

final class RemoveVariationStock
{
    public function __construct(private readonly ProductRepository $repository) {}

    public function execute(VariationStockMovementInput $input): Product
    {
        $product = $this->repository->findById($input->productId);
        $product->findVariation($input->variationId)->removeStock($input->quantity);

        return $this->repository->save($product);
    }
}
