<?php

declare(strict_types=1);

namespace App\Application\Product\DTO;

final class CreateProductInput
{
    public function __construct(
        public readonly string $name,
        public readonly string $sku,
        public readonly int $priceInCents,
        public readonly int $initialStock = 0,
    ) {}
}
