<?php

declare(strict_types=1);

namespace App\Application\Product\DTO;

final class AddVariationInput
{
    public function __construct(
        public readonly int $productId,
        public readonly string $sku,
        public readonly ?string $color,
        public readonly ?string $size,
        public readonly int $priceInCents,
        public readonly int $initialStock = 0,
    ) {}
}
