<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    // Tüm ürünleri listele
    public function index()
    {
        try {
            $inventory = DB::table('inventory')->get();
            return response()->json([
                'success' => true,
                'data' => $inventory
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Hata: ' . $e->getMessage()
            ], 500);
        }
    }

    // TEK ürünü getir - product_id ile
    public function show($id)
    {
        try {
            $product = DB::table('inventory')
                ->where('product_id', $id)
                ->first();

            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ürün bulunamadı'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $product
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Hata: ' . $e->getMessage()
            ], 500);
        }
    }

    // Stok kontrolü
    public function checkStock(Request $request)
    {
        $productId = $request->input('product_id');
        $quantity = $request->input('quantity');

        try {
            $product = DB::table('inventory')
                ->where('product_id', $productId)
                ->first();

            if (!$product) {
                return response()->json([
                    'available' => false,
                    'message' => 'Ürün bulunamadı'
                ]);
            }

            return response()->json([
                'available' => $product->stock >= $quantity,
                'current_stock' => $product->stock,
                'requested' => $quantity
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Hata: ' . $e->getMessage()
            ], 500);
        }
    }

    // Stok azalt - URL parametresi ile
    public function decrease($id, Request $request)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        try {
            $product = DB::table('inventory')
                ->where('product_id', $id)
                ->first();

            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ürün bulunamadı'
                ], 404);
            }

            if ($product->stock < $validated['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Yetersiz stok'
                ], 400);
            }

            DB::table('inventory')
                ->where('product_id', $id)
                ->decrement('stock', $validated['quantity']);

            return response()->json([
                'success' => true,
                'message' => 'Stok güncellendi',
                'data' => DB::table('inventory')
                    ->where('product_id', $id)
                    ->first()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Hata: ' . $e->getMessage()
            ], 500);
        }
    }
}
