<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationController extends Controller
{
    /**
     * Bildirim gönder
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'type' => 'required|string',
            'data' => 'required|array'
        ]);

        try {
            // Bildirimi veritabanına kaydet
            $notification = Notification::create([
                'email' => $validated['email'],
                'type' => $validated['type'],
                'data' => json_encode($validated['data']),
                'status' => 'pending'
            ]);

            // Bildirim tipine göre işle
            $message = $this->prepareMessage($validated['type'], $validated['data']);

            // Gerçek uygulamada Mail::send kullanılır
            // Şimdilik sadece log'a yazalım
            Log::info("Email gönderildi", [
                'to' => $validated['email'],
                'type' => $validated['type'],
                'message' => $message
            ]);

            // Bildirimi güncelle
            $notification->update([
                'status' => 'sent',
                'sent_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bildirim gönderildi',
                'data' => [
                    'notification_id' => $notification->id,
                    'email' => $notification->email,
                    'type' => $notification->type
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error("Bildirim gönderilemedi: " . $e->getMessage());

            if (isset($notification)) {
                $notification->update(['status' => 'failed']);
            }

            return response()->json([
                'success' => false,
                'message' => 'Bildirim gönderilemedi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bildirim mesajını hazırla
     */
    private function prepareMessage(string $type, array $data): string
    {
        return match($type) {
            'order_created' => "Merhaba {$data['customer_name']}, siparişiniz (#{$data['order_id']}) başarıyla oluşturuldu.",
            'order_shipped' => "Siparişiniz (#{$data['order_id']}) kargoya verildi. Takip numarası: {$data['tracking_number']}",
            'order_delivered' => "Siparişiniz (#{$data['order_id']}) teslim edildi. Bizi tercih ettiğiniz için teşekkürler!",
            'low_stock' => "Dikkat! Ürün #{$data['product_id']} için stok seviyesi düşük: {$data['quantity']} adet kaldı.",
            default => "Bilgilendirme mesajı"
        };
    }

    /**
     * Bildirim geçmişini getir
     */
    public function history(Request $request): JsonResponse
    {
        $query = Notification::query();

        if ($request->has('email')) {
            $query->where('email', $request->email);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $notifications = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }

    /**
     * Bildirim detayını getir
     */
    public function show(int $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Bildirim bulunamadı'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $notification
        ]);
    }
}

// Notification Model (app/Models/Notification.php)
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'email',
        'type',
        'data',
        'status',
        'sent_at'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}
