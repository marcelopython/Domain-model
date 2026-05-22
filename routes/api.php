<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariationController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index']);
    Route::post('/', [ProductController::class, 'store']);
    Route::get('{id}', [ProductController::class, 'show'])->whereNumber('id');
    Route::post('{id}/stock/add', [ProductController::class, 'addStock'])->whereNumber('id');
    Route::post('{id}/stock/remove', [ProductController::class, 'removeStock'])->whereNumber('id');

    Route::prefix('{id}/variations')->whereNumber('id')->group(function () {
        Route::get('/', [ProductVariationController::class, 'index']);
        Route::post('/', [ProductVariationController::class, 'store']);
        Route::delete('{variationId}', [ProductVariationController::class, 'destroy'])->whereNumber('variationId');
        Route::post('{variationId}/stock/add', [ProductVariationController::class, 'addStock'])->whereNumber('variationId');
        Route::post('{variationId}/stock/remove', [ProductVariationController::class, 'removeStock'])->whereNumber('variationId');
    });
});
