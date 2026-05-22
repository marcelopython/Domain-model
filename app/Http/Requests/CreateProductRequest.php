<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Product\DTO\CreateProductInput;
use Illuminate\Foundation\Http\FormRequest;

final class CreateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:30'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'initial_stock' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function toInput(): CreateProductInput
    {
        return new CreateProductInput(
            name: (string) $this->input('name'),
            sku: (string) $this->input('sku'),
            priceInCents: (int) $this->input('price_cents'),
            initialStock: (int) $this->input('initial_stock', 0),
        );
    }
}
