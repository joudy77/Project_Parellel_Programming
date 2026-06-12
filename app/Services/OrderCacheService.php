<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * OrderCacheService
 * المتطلب 6: Distributed Caching - طبقة كاش الطلبات
 * يخفف الحمل على DB عند جلب الطلبات المتكررة
 */
class OrderCacheService
{
    const KEY_ALL_ORDERS = 'orders:all';
    const KEY_USER_ORDERS = 'orders:user:';
    const KEY_SINGLE_ORDER = 'orders:single:';
    const TTL_MINUTES = 5;

    /**
     * جلب كل الطلبات مع الكاش
     * نقطة المزامنة: Cache::remember يمنع تنفيذ الاستعلام
     * أكثر من مرة عند الطلبات المتزامنة
     */
    public function getAllOrders(): array
    {
        return Cache::remember(
            self::KEY_ALL_ORDERS,
            now()->addMinutes(self::TTL_MINUTES),
            function () {
                Log::info('[Cache MISS] جلب كل الطلبات من DB');
                return Order::with('items')->get()->toArray();
            }
        );
    }

    /**
     * جلب طلبات مستخدم معين مع الكاش
     * كل مستخدم له مفتاح كاش منفصل
     */
    public function getUserOrders(int $userId): array
    {
        return Cache::remember(
            self::KEY_USER_ORDERS . $userId,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($userId) {
                Log::info("[Cache MISS] جلب طلبات المستخدم #{$userId} من DB");
                return Order::where('user_id', $userId)
                    ->with('items')
                    ->get()
                    ->toArray();
            }
        );
    }

    /**
     * جلب طلب واحد مع الكاش
     */
    public function getOrderById(int $id): ?array
    {
        return Cache::remember(
            self::KEY_SINGLE_ORDER . $id,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($id) {
                Log::info("[Cache MISS] جلب الطلب #{$id} من DB");
                $order = Order::with('items')->find($id);
                return $order ? $order->toArray() : null;
            }
        );
    }

    /**
     * إبطال كاش المستخدم عند إنشاء/حذف طلب
     * Cache Invalidation ضروري لمنع البيانات القديمة
     */
    public function invalidateUserOrders(int $userId): void
    {
        Cache::forget(self::KEY_USER_ORDERS . $userId);
        Cache::forget(self::KEY_ALL_ORDERS);
        Log::info("[Cache INVALIDATED] طلبات المستخدم #{$userId}");
    }

    public function invalidateOrder(int $orderId, int $userId): void
    {
        Cache::forget(self::KEY_SINGLE_ORDER . $orderId);
        Cache::forget(self::KEY_USER_ORDERS . $userId);
        Cache::forget(self::KEY_ALL_ORDERS);
        Log::info("[Cache INVALIDATED] الطلب #{$orderId}");
    }
}