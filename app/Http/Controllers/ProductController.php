<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Product\AddStock;
use App\Application\Product\CreateProduct;
use App\Application\Product\FindProduct;
use App\Application\Product\ListProducts;
use App\Application\Product\RemoveStock;
use App\Http\Requests\CreateProductRequest;
use App\Http\Requests\StockMovementRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;

final class ProductController extends Controller
{
    public function index(ListProducts $useCase): JsonResponse
    {
        $products = array_map(
            fn ($p) => ProductResource::toArray($p),
            $useCase->execute(),
        );

        return response()->json(['data' => $products]);
    }

    public function show(int $id, FindProduct $useCase): JsonResponse
    {
        $product = $useCase->execute($id);

        return response()->json(['data' => ProductResource::toArray($product)]);
    }

    public function store(CreateProductRequest $request, CreateProduct $useCase): JsonResponse
    {
        $product = $useCase->execute($request->toInput());

        return response()->json(
            ['data' => ProductResource::toArray($product)],
            JsonResponse::HTTP_CREATED,
        );
    }

    public function addStock(int $id, StockMovementRequest $request, AddStock $useCase): JsonResponse
    {
        $product = $useCase->execute($request->toInput($id));

        return response()->json(['data' => ProductResource::toArray($product)]);
    }

    public function removeStock(int $id, StockMovementRequest $request, RemoveStock $useCase): JsonResponse
    {
        $product = $useCase->execute($request->toInput($id));

        return response()->json(['data' => ProductResource::toArray($product)]);
    }
}
