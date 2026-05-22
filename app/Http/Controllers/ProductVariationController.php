<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Product\AddVariation;
use App\Application\Product\AddVariationStock;
use App\Application\Product\ListVariations;
use App\Application\Product\RemoveVariation;
use App\Application\Product\RemoveVariationStock;
use App\Http\Requests\AddVariationRequest;
use App\Http\Requests\VariationStockMovementRequest;
use App\Http\Resources\ProductVariationResource;
use Illuminate\Http\JsonResponse;

final class ProductVariationController extends Controller
{
    public function index(int $productId, ListVariations $useCase): JsonResponse
    {
        $data = array_map(
            fn ($v) => ProductVariationResource::toArray($v),
            $useCase->execute($productId),
        );

        return response()->json(['data' => $data]);
    }

    public function store(int $productId, AddVariationRequest $request, AddVariation $useCase): JsonResponse
    {
        $product = $useCase->execute($request->toInput($productId));
        $variations = $product->variations();
        $created = end($variations);

        return response()->json(
            ['data' => $created ? ProductVariationResource::toArray($created) : null],
            JsonResponse::HTTP_CREATED,
        );
    }

    public function destroy(int $productId, int $variationId, RemoveVariation $useCase): JsonResponse
    {
        $useCase->execute($productId, $variationId);

        return response()->json(null, JsonResponse::HTTP_NO_CONTENT);
    }

    public function addStock(
        int $productId,
        int $variationId,
        VariationStockMovementRequest $request,
        AddVariationStock $useCase,
    ): JsonResponse {
        $product = $useCase->execute($request->toInput($productId, $variationId));
        $variation = $product->findVariation($variationId);

        return response()->json(['data' => ProductVariationResource::toArray($variation)]);
    }

    public function removeStock(
        int $productId,
        int $variationId,
        VariationStockMovementRequest $request,
        RemoveVariationStock $useCase,
    ): JsonResponse {
        $product = $useCase->execute($request->toInput($productId, $variationId));
        $variation = $product->findVariation($variationId);

        return response()->json(['data' => ProductVariationResource::toArray($variation)]);
    }
}
