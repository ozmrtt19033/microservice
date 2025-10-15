<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'service' => 'inventory-service']);
});

Route::prefix('inventory')->group(function () {
    Route::get('/', [InventoryController::class, 'index']);
    Route::get('/{id}', [InventoryController::class, 'show']);
    Route::post('/{id}/decrease', [InventoryController::class, 'decrease']);
});
