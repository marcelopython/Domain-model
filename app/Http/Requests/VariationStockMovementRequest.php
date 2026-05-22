<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Product\DTO\VariationStockMovementInput;
use Illuminate\Foundation\Http\FormRequest;

final class VariationStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function toInput(int $productId, int $variationId): VariationStockMovementInput
    {
        return new VariationStockMovementInput(
            productId: $productId,
            variationId: $variationId,
            quantity: (int) $this->input('quantity'),
        );
    }
}
