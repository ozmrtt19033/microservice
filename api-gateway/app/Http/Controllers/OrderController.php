<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class OrderController extends Controller
{
    private $orderServiceUrl;
    private $inventoryServiceUrl;
    private $notificationServiceUrl;

    public function __construct()
    {
        $this->orderServiceUrl = env('ORDER_SERVICE_URL', 'http://localhost:8001');
        $this->inventoryServiceUrl = env('INVENTORY_SERVICE_URL', 'http://localhost:8002');
        $this->notificationServiceUrl = env('NOTIFICATION_SERVICE_URL', 'http://localhost:8003');
    }

    /**
     * Tüm siparişleri listele
     */
    public function index()
    {
        try {
            $response = Http::timeout(5)
                ->get("{$this->orderServiceUrl}/api/orders");

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Siparişler getirilemedi'
                ], 503);
            }

            return response()->json($response->json());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Yeni sipariş oluştur
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'customer_email' => 'required|email',
            'customer_name' => 'required|string',
        ]);

        try {
            // 1. Stok kontrolü yap
            $inventoryResponse = Http::timeout(5)
                ->get("{$this->inventoryServiceUrl}/api/inventory/check", [
                    'product_id' => $validated['product_id'],
                    'quantity' => $validated['quantity']
                ]);

            if (!$inventoryResponse->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok servisi yanıt vermiyor'
                ], 503);
            }

            $inventoryData = $inventoryResponse->json();

            if (!$inventoryData['available']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Yeterli stok yok'
                ], 400);
            }

            // 2. Sipariş oluştur
            $orderResponse = Http::timeout(5)
                ->post("{$this->orderServiceUrl}/api/orders", $validated);

            if (!$orderResponse->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sipariş oluşturulamadı'
                ], 503);
            }

            $orderData = $orderResponse->json();

            // 3. Stok güncelle
            $updateInventory = Http::timeout(5)
                ->post("{$this->inventoryServiceUrl}/api/inventory/decrease", [
                    'product_id' => $validated['product_id'],
                    'quantity' => $validated['quantity']
                ]);

            if (!$updateInventory->successful()) {
                // Compensating transaction: Siparişi iptal et
                Http::delete("{$this->orderServiceUrl}/api/orders/{$orderData['data']['order_id']}");

                return response()->json([
                    'success' => false,
                    'message' => 'Stok güncellenemedi, sipariş iptal edildi'
                ], 503);
            }

            // 4. Bildirim gönder (asenkron, hata önemli değil)
            Http::async()->post("{$this->notificationServiceUrl}/api/notifications/send", [
                'email' => $validated['customer_email'],
                'type' => 'order_created',
                'data' => [
                    'order_id' => $orderData['data']['order_id'],
                    'customer_name' => $validated['customer_name']
                ]
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Sipariş başarıyla oluşturuldu',
                'data' => $orderData['data']
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sipariş detayını getir
     */
    public function show($id)
    {
        try {
            $response = Http::timeout(5)
                ->get("{$this->orderServiceUrl}/api/orders/{$id}");

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sipariş bulunamadı'
                ], 404);
            }

            return response()->json($response->json());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }
}
