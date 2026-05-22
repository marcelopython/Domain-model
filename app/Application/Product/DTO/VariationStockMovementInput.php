<?php

declare(strict_types=1);

namespace App\Application\Product\DTO;

final class VariationStockMovementInput
{
    public function __construct(
        public readonly int $productId,
        public readonly int $variationId,
        public readonly int $quantity,
    ) {}
}
