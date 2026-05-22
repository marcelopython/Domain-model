<?php

use App\Domain\Product\Exceptions\DuplicateVariationException;
use App\Domain\Product\Exceptions\InsufficientStockException;
use App\Domain\Product\Exceptions\InvalidPriceException;
use App\Domain\Product\Exceptions\InvalidSkuException;
use App\Domain\Product\Exceptions\InvalidStockException;
use App\Domain\Product\Exceptions\InvalidVariationAttributeException;
use App\Domain\Product\Exceptions\ProductNotFoundException;
use App\Domain\Product\Exceptions\SkuAlreadyExistsException;
use App\Domain\Product\Exceptions\VariationNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'api',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ProductNotFoundException|VariationNotFoundException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 404);
            }
        });

        $exceptions->render(function (SkuAlreadyExistsException|DuplicateVariationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 409);
            }
        });

        $exceptions->render(function (InsufficientStockException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 422);
            }
        });

        $exceptions->render(function (
            InvalidSkuException|
            InvalidPriceException|
            InvalidStockException|
            InvalidVariationAttributeException $e,
            Request $request,
        ) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 422);
            }
        });
    })->create();
