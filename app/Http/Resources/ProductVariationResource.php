<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Product\ProductVariation;

final class ProductVariationResource
{
    public static function toArray(ProductVariation $variation): array
    {
        $attrs = $variation->attributes();

        return [
            'id' => $variation->id(),
            'sku' => (string) $variation->sku(),
            'color' => $attrs->color?->value,
            'size' => $attrs->size?->value,
            'label' => $attrs->label(),
            'price_cents' => $variation->price()->cents,
            'price' => $variation->price()->toFloat(),
            'stock' => $variation->stock()->quantity,
        ];
    }
}
