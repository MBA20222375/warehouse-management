<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// Route names are prefixed so the API never shadows a web route name:
// without this, route('products.index') resolved to /api/v1/products and every
// "products" link and post-save redirect in the UI landed on JSON.
Route::prefix('v1')->name('api.')->group(function () {
    Route::post('login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'can:api.use'])->group(function () {
        Route::post('logout', [Api\AuthController::class, 'logout']);
        Route::get('me', [Api\AuthController::class, 'me']);

        Route::get('products/lookup/{code}', [Api\ProductController::class, 'lookup']);
        Route::apiResource('products', Api\ProductController::class);
        Route::get('warehouses', [Api\StockController::class, 'warehouses']);
        Route::get('stock', [Api\StockController::class, 'levels']);
        Route::get('movements', [Api\StockController::class, 'movements']);
        Route::post('movements', [Api\StockController::class, 'move']);
        Route::post('transfers', [Api\StockController::class, 'transfer']);

        Route::get('purchase-orders', [Api\OrderController::class, 'purchaseOrders']);
        Route::post('purchase-orders/{order}/receive', [Api\OrderController::class, 'receive']);
        Route::get('sales-orders', [Api\OrderController::class, 'salesOrders']);
        Route::post('sales-orders/{order}/dispatch', [Api\OrderController::class, 'dispatch']);

        Route::get('reports/{type}', [Api\ReportController::class, 'show']);
        Route::get('reorder-suggestions', [Api\ReportController::class, 'reorder']);
    });
});
