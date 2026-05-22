<?php

declare(strict_types=1);

namespace App\Domain\Product;

use App\Domain\Product\Exceptions\DuplicateVariationException;
use App\Domain\Product\Exceptions\VariationNotFoundException;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;

final class Product
{
    /** @var ProductVariation[] */
    private array $variations;

    /** @param ProductVariation[] $variations */
    private function __construct(
        private ?int $id,
        private string $name,
        private Sku $sku,
        private Price $price,
        private Stock $stock,
        array $variations = [],
    ) {
        $this->variations = array_values($variations);
    }

    public static function create(string $name, Sku $sku, Price $price, Stock $stock): self
    {
        return new self(null, self::guardName($name), $sku, $price, $stock);
    }

    /** @param ProductVariation[] $variations */
    public static function reconstitute(
        int $id,
        string $name,
        Sku $sku,
        Price $price,
        Stock $stock,
        array $variations = [],
    ): self {
        return new self($id, $name, $sku, $price, $stock, $variations);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function assignId(int $id): void
    {
        if ($this->id !== null) {
            throw new \LogicException('Product already has an id assigned.');
        }
        $this->id = $id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function sku(): Sku
    {
        return $this->sku;
    }

    public function price(): Price
    {
        return $this->price;
    }

    public function stock(): Stock
    {
        return $this->stock;
    }

    public function rename(string $name): void
    {
        $this->name = self::guardName($name);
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

    /** @return ProductVariation[] */
    public function variations(): array
    {
        return $this->variations;
    }

    public function hasVariations(): bool
    {
        return $this->variations !== [];
    }

    public function addVariation(ProductVariation $variation): void
    {
        foreach ($this->variations as $existing) {
            if ($existing->attributes()->equals($variation->attributes())) {
                throw DuplicateVariationException::attributes($variation->attributes()->label());
            }
            if ($existing->sku()->equals($variation->sku())) {
                throw DuplicateVariationException::sku((string) $variation->sku());
            }
        }
        $this->variations[] = $variation;
    }

    public function findVariation(int $variationId): ProductVariation
    {
        foreach ($this->variations as $variation) {
            if ($variation->id() === $variationId) {
                return $variation;
            }
        }
        throw VariationNotFoundException::withId($variationId);
    }

    public function removeVariation(int $variationId): void
    {
        foreach ($this->variations as $index => $variation) {
            if ($variation->id() === $variationId) {
                array_splice($this->variations, $index, 1);
                return;
            }
        }
        throw VariationNotFoundException::withId($variationId);
    }

    public function totalStock(): int
    {
        if (! $this->hasVariations()) {
            return $this->stock->quantity;
        }
        return array_sum(array_map(
            fn (ProductVariation $v) => $v->stock()->quantity,
            $this->variations,
        ));
    }

    private static function guardName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Product name cannot be empty.');
        }
        if (mb_strlen($name) > 150) {
            throw new \InvalidArgumentException('Product name is too long (max 150 chars).');
        }
        return $name;
    }
}
