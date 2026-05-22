<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Application\Product\DTO\AddVariationInput;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;
use App\Domain\Product\ProductVariation;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use App\Domain\Product\ValueObjects\VariationAttributes;

final class AddVariation
{
    public function __construct(private readonly ProductRepository $repository) {}

    public function execute(AddVariationInput $input): Product
    {
        $product = $this->repository->findById($input->productId);

        $variation = ProductVariation::create(
            sku: Sku::fromString($input->sku),
            attributes: VariationAttributes::fromStrings($input->color, $input->size),
            price: Price::fromCents($input->priceInCents),
            stock: Stock::of($input->initialStock),
        );

        $product->addVariation($variation);

        return $this->repository->save($product);
    }
}
