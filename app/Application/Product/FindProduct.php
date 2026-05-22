<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;

final class FindProduct
{
    public function __construct(private readonly ProductRepository $repository) {}

    public function execute(int $id): Product
    {
        return $this->repository->findById($id);
    }
}
