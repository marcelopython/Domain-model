<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Application\Product\DTO\CreateProductInput;
use App\Domain\Product\Exceptions\SkuAlreadyExistsException;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;

final class CreateProduct
{
    public function __construct(private readonly ProductRepository $repository) {}

    public function execute(CreateProductInput $input): Product
    {
        $sku = Sku::fromString($input->sku);

        if ($this->repository->findBySku($sku) !== null) {
            throw SkuAlreadyExistsException::withSku((string) $sku);
        }

        $product = Product::create(
            name: $input->name,
            sku: $sku,
            price: Price::fromCents($input->priceInCents),
            stock: Stock::of($input->initialStock),
        );

        return $this->repository->save($product);
    }
}
