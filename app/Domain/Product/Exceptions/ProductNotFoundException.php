<?php

declare(strict_types=1);

namespace App\Domain\Product\Exceptions;

final class ProductNotFoundException extends DomainException
{
    public static function withId(int $id): self
    {
        return new self("Product with id {$id} not found.");
    }

    public static function withSku(string $sku): self
    {
        return new self("Product with SKU {$sku} not found.");
    }
}
