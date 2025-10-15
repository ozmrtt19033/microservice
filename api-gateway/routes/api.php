<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

// Test route
Route::get('/', function () {
    return response()->json([
        'message' => 'API Gateway çalışıyor!',
        'timestamp' => now()
    ]);
});

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);           // listOrders yerine index
    Route::post('/', [OrderController::class, 'store']);          // createOrder yerine store
    Route::get('/{id}', [OrderController::class, 'show']);        // getOrder yerine show
});
