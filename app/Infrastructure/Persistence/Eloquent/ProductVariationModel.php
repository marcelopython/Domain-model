<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int      $id
 * @property int      $product_id
 * @property string   $sku
 * @property ?string  $color
 * @property ?string  $size
 * @property int      $price_cents
 * @property int      $stock
 */
final class ProductVariationModel extends Model
{
    protected $table = 'product_variations';

    protected $fillable = ['product_id', 'sku', 'color', 'size', 'price_cents', 'stock'];

    protected $casts = [
        'price_cents' => 'integer',
        'stock' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id');
    }
}
