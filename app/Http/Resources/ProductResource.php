<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Product\Product;

final class ProductResource
{
    public static function toArray(Product $product): array
    {
        return [
            'id' => $product->id(),
            'name' => $product->name(),
            'sku' => (string) $product->sku(),
            'price_cents' => $product->price()->cents,
            'price' => $product->price()->toFloat(),
            'stock' => $product->stock()->quantity,
            'has_variations' => $product->hasVariations(),
            'total_stock' => $product->totalStock(),
            'variations' => array_map(
                fn ($v) => ProductVariationResource::toArray($v),
                $product->variations(),
            ),
        ];
    }
}
