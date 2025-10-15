<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * Yeni sipariş oluştur
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();

        try {
            // 1. Stok kontrolü yap
            $stockCheck = $this->checkInventory($validated['items']);

            if (!$stockCheck['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Yetersiz stok',
                    'errors' => $stockCheck['errors']
                ], 400);
            }

            // 2. Siparişi oluştur
            $order = Order::create([
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'status' => 'pending',
                'total_amount' => 0
            ]);

            $totalAmount = 0;

            // 3. Sipariş kalemlerini ekle
            foreach ($validated['items'] as $item) {
                $product = $stockCheck['products'][$item['product_id']];
                $itemTotal = $product['price'] * $item['quantity'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $product['name'],
                    'quantity' => $item['quantity'],
                    'price' => $product['price'],
                    'subtotal' => $itemTotal
                ]);

                $totalAmount += $itemTotal;
            }

            // 4. Toplam tutarı güncelle
            $order->update(['total_amount' => $totalAmount]);

            // 5. Stoktan düş
            $this->decreaseInventory($validated['items']);

            // 6. Notification service'e bildirim gönder
            $this->sendNotification($order);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sipariş başarıyla oluşturuldu',
                'data' => $order->load('items')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Order creation failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Sipariş oluşturulamadı: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stok kontrolü yap
     */
    private function checkInventory(array $items): array
    {
        try {
            $inventoryUrl = env('INVENTORY_SERVICE_URL', 'http://inventory-service:8002');

            // DEBUG: URL'yi logla
            Log::info('Inventory URL: ' . $inventoryUrl);

            $products = [];
            $errors = [];

            foreach ($items as $item) {
                $url = "{$inventoryUrl}/api/inventory/{$item['product_id']}";

                // DEBUG: İstek URL'ini logla
                Log::info('Requesting: ' . $url);

                $response = Http::timeout(5)->get($url);

                // DEBUG: Response'u logla
                Log::info('Response Status: ' . $response->status());
                Log::info('Response Body: ' . $response->body());

                if ($response->successful()) {
                    $data = $response->json();

                    // DEBUG: Parse edilen veriyi logla
                    Log::info('Parsed data:', $data);

                    $product = $data['data'];

                    if ($product['stock'] < $item['quantity']) {
                        $errors[] = "Ürün: {$product['product_name']} - Mevcut stok: {$product['stock']}, İstenen: {$item['quantity']}";
                    }

                    $prices = [
                        1 => 150.00,
                        2 => 75.00,
                        3 => 120.00,
                        4 => 200.00,
                        5 => 50.00
                    ];

                    $products[$item['product_id']] = [
                        'name' => $product['product_name'],
                        'price' => $prices[$item['product_id']] ?? 100.00,
                        'stock' => $product['stock']
                    ];
                } else {
                    $errors[] = "Ürün ID {$item['product_id']} bulunamadı";
                    Log::error('Failed to fetch product ' . $item['product_id']);
                }
            }

            return [
                'success' => empty($errors),
                'errors' => $errors,
                'products' => $products
            ];

        } catch (\Exception $e) {
            Log::error('Inventory check failed: ' . $e->getMessage());
            return [
                'success' => false,
                'errors' => ['Stok servisi ile bağlantı kurulamadı: ' . $e->getMessage()]
            ];
        }
    }
    /**
     * Stoktan düş
     */
    private function decreaseInventory(array $items): void
    {
        try {
            $inventoryUrl = env('INVENTORY_SERVICE_URL', 'http://inventory-service:8002');

            foreach ($items as $item) {
                Http::timeout(5)->post("{$inventoryUrl}/api/inventory/{$item['product_id']}/decrease", [
                    'quantity' => $item['quantity']
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Inventory decrease failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Bildirim gönder
     */
    private function sendNotification(Order $order): void
    {
        try {
            $notificationUrl = env('NOTIFICATION_SERVICE_URL', 'http://notification-service:8003');

            Http::timeout(3)->post("{$notificationUrl}/api/notifications", [
                'type' => 'order_created',
                'order_id' => $order->id,
                'customer_email' => $order->customer_email,
                'message' => "Siparişiniz (#{$order->id}) başarıyla oluşturuldu. Toplam: {$order->total_amount} TL"
            ]);
        } catch (\Exception $e) {
            // Bildirim hatası siparişi etkilemesin
            Log::warning('Notification sending failed: ' . $e->getMessage());
        }
    }

    /**
     * Tüm siparişleri listele
     */
    public function index(): JsonResponse
    {
        $orders = Order::with('items')->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Sipariş detayını getir
     */
    public function show(int $id): JsonResponse
    {
        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Sipariş bulunamadı'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    /**
     * Sipariş durumunu güncelle
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,processing,completed,cancelled'
        ]);

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Sipariş bulunamadı'
            ], 404);
        }

        $order->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Sipariş durumu güncellendi',
            'data' => $order->load('items')
        ]);
    }

    /**
     * Siparişi iptal et
     */
    public function cancel(int $id): JsonResponse
    {
        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Sipariş bulunamadı'
            ], 404);
        }

        if ($order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Bu sipariş iptal edilemez'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Stokları geri ekle
            $inventoryUrl = env('INVENTORY_SERVICE_URL', 'http://inventory-service:8002');

            foreach ($order->items as $item) {
                Http::timeout(5)->post("{$inventoryUrl}/api/inventory/{$item->product_id}/increase", [
                    'quantity' => $item->quantity
                ]);
            }

            // Sipariş durumunu güncelle
            $order->update(['status' => 'cancelled']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sipariş iptal edildi',
                'data' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Order cancellation failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Sipariş iptal edilemedi'
            ], 500);
        }
    }
}
