<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Product\DTO\AddVariationInput;
use Illuminate\Foundation\Http\FormRequest;

final class AddVariationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:30'],
            'color' => ['nullable', 'string', 'max:50'],
            'size' => ['nullable', 'string', 'max:20'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'initial_stock' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(int $productId): AddVariationInput
    {
        return new AddVariationInput(
            productId: $productId,
            sku: (string) $this->input('sku'),
            color: $this->input('color'),
            size: $this->input('size'),
            priceInCents: (int) $this->input('price_cents'),
            initialStock: (int) $this->input('initial_stock', 0),
        );
    }
}
