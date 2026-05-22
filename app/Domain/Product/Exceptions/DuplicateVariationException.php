<?php

declare(strict_types=1);

namespace App\Domain\Product\Exceptions;

final class DuplicateVariationException extends DomainException
{
    public static function attributes(string $label): self
    {
        return new self("A variation with attributes '{$label}' already exists for this product.");
    }

    public static function sku(string $sku): self
    {
        return new self("A variation with SKU '{$sku}' already exists for this product.");
    }
}
