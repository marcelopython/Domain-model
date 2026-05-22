<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Application\Product\DTO\StockMovementInput;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;

final class AddStock
{
    public function __construct(private readonly ProductRepository $repository) {}

    public function execute(StockMovementInput $input): Product
    {
        $product = $this->repository->findById($input->productId);
        $product->addStock($input->quantity);

        return $this->repository->save($product);
    }
}
