<?php

declare(strict_types=1);

namespace App\Domain\Product;

use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use App\Domain\Product\ValueObjects\VariationAttributes;

final class ProductVariation
{
    private function __construct(
        private ?int $id,
        private Sku $sku,
        private VariationAttributes $attributes,
        private Price $price,
        private Stock $stock,
    ) {}

    public static function create(
        Sku $sku,
        VariationAttributes $attributes,
        Price $price,
        Stock $stock,
    ): self {
        return new self(null, $sku, $attributes, $price, $stock);
    }

    public static function reconstitute(
        int $id,
        Sku $sku,
        VariationAttributes $attributes,
        Price $price,
        Stock $stock,
    ): self {
        return new self($id, $sku, $attributes, $price, $stock);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function assignId(int $id): void
    {
        if ($this->id !== null) {
            throw new \LogicException('Variation already has an id assigned.');
        }
        $this->id = $id;
    }

    public function sku(): Sku
    {
        return $this->sku;
    }

    public function attributes(): VariationAttributes
    {
        return $this->attributes;
    }

    public function price(): Price
    {
        return $this->price;
    }

    public function stock(): Stock
    {
        return $this->stock;
    }

    public function changePrice(Price $price): void
    {
        $this->price = $price;
    }

    public function addStock(int $quantity): void
    {
        $this->stock = $this->stock->increaseBy($quantity);
    }

    public function removeStock(int $quantity): void
    {
        $this->stock = $this->stock->decreaseBy($quantity);
    }
}
