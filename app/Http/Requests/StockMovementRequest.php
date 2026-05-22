<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Product\DTO\StockMovementInput;
use Illuminate\Foundation\Http\FormRequest;

final class StockMovementRequest extends FormRequest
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

    public function toInput(int $productId): StockMovementInput
    {
        return new StockMovementInput(
            productId: $productId,
            quantity: (int) $this->input('quantity'),
        );
    }
}
