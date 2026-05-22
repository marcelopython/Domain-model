<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int    $id
 * @property string $name
 * @property string $sku
 * @property int    $price_cents
 * @property int    $stock
 */
final class ProductModel extends Model
{
    protected $table = 'products';

    protected $fillable = ['name', 'sku', 'price_cents', 'stock'];

    protected $casts = [
        'price_cents' => 'integer',
        'stock' => 'integer',
    ];

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariationModel::class, 'product_id');
    }
}
