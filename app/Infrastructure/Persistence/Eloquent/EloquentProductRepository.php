<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Product\Exceptions\ProductNotFoundException;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;
use App\Domain\Product\ProductVariation;
use App\Domain\Product\ValueObjects\Price;
use App\Domain\Product\ValueObjects\Sku;
use App\Domain\Product\ValueObjects\Stock;
use App\Domain\Product\ValueObjects\VariationAttributes;
use Illuminate\Support\Facades\DB;

final class EloquentProductRepository implements ProductRepository
{
    public function save(Product $product): Product
    {
        return DB::transaction(function () use ($product) {
            $attributes = [
                'name' => $product->name(),
                'sku' => (string) $product->sku(),
                'price_cents' => $product->price()->cents,
                'stock' => $product->stock()->quantity,
            ];

            if ($product->id() === null) {
                $model = ProductModel::create($attributes);
                $product->assignId($model->id);
            } else {
                $model = ProductModel::query()->findOrFail($product->id());
                $model->fill($attributes)->save();
            }

            $this->syncVariations($product);

            return $product;
        });
    }

    public function findById(int $id): Product
    {
        $model = ProductModel::query()->with('variations')->find($id);

        if ($model === null) {
            throw ProductNotFoundException::withId($id);
        }

        return $this->toDomain($model);
    }

    public function findBySku(Sku $sku): ?Product
    {
        $model = ProductModel::query()->with('variations')->where('sku', (string) $sku)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    /** @return Product[] */
    public function all(): array
    {
        return ProductModel::query()
            ->with('variations')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductModel $m) => $this->toDomain($m))
            ->all();
    }

    public function delete(Product $product): void
    {
        if ($product->id() === null) {
            return;
        }
        ProductModel::query()->whereKey($product->id())->delete();
    }

    private function syncVariations(Product $product): void
    {
        $existingIds = ProductVariationModel::query()
            ->where('product_id', $product->id())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $keptIds = [];

        foreach ($product->variations() as $variation) {
            $attrs = $variation->attributes();
            $row = [
                'product_id' => $product->id(),
                'sku' => (string) $variation->sku(),
                'color' => $attrs->color?->value,
                'size' => $attrs->size?->value,
                'price_cents' => $variation->price()->cents,
                'stock' => $variation->stock()->quantity,
            ];

            if ($variation->id() === null) {
                $model = ProductVariationModel::create($row);
                $variation->assignId((int) $model->id);
            } else {
                ProductVariationModel::query()->whereKey($variation->id())->update($row);
            }
            $keptIds[] = $variation->id();
        }

        $toDelete = array_diff($existingIds, $keptIds);
        if ($toDelete !== []) {
            ProductVariationModel::query()->whereIn('id', $toDelete)->delete();
        }
    }

    private function toDomain(ProductModel $model): Product
    {
        $variations = $model->variations->map(
            fn (ProductVariationModel $v) => ProductVariation::reconstitute(
                id: (int) $v->id,
                sku: Sku::fromString($v->sku),
                attributes: VariationAttributes::fromStrings($v->color, $v->size),
                price: Price::fromCents((int) $v->price_cents),
                stock: Stock::of((int) $v->stock),
            ),
        )->all();

        return Product::reconstitute(
            id: (int) $model->id,
            name: $model->name,
            sku: Sku::fromString($model->sku),
            price: Price::fromCents((int) $model->price_cents),
            stock: Stock::of((int) $model->stock),
            variations: $variations,
        );
    }
}
