<?php

declare(strict_types=1);

namespace App\Application\Product\DTO;

final class StockMovementInput
{
    public function __construct(
        public readonly int $productId,
        public readonly int $quantity,
    ) {}
}
