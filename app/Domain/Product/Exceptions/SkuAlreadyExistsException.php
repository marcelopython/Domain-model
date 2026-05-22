<?php

declare(strict_types=1);

namespace App\Domain\Product\Exceptions;

final class SkuAlreadyExistsException extends DomainException
{
    public static function withSku(string $sku): self
    {
        return new self("A product with SKU '{$sku}' already exists.");
    }
}
