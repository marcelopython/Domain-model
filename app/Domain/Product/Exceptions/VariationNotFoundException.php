<?php

declare(strict_types=1);

namespace App\Domain\Product\Exceptions;

final class VariationNotFoundException extends DomainException
{
    public static function withId(int $id): self
    {
        return new self("Variation with id {$id} not found in product.");
    }
}
