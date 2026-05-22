<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Domain\Product\ProductRepository;

final class ListProducts
{
    public function __construct(private readonly ProductRepository $repository) {}

    /** @return \App\Domain\Product\Product[] */
    public function execute(): array
    {
        return $this->repository->all();
    }
}
