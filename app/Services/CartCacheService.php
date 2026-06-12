<?php

namespace App\Services;

use App\Models\OrderItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * CartCacheService
 * المتطلب 6: Distributed Caching - طبقة كاش السلة
 * يخفف الاستعلامات المتكررة على سلة المستخدم
 */
class CartCacheService
{
    const KEY_USER_CART = 'cart:user:';
    const TTL_MINUTES = 3;

    /**
     * جلب سلة مستخدم مع الكاش
     * TTL قصير (3 دقائق) لأن السلة تتغير كثيراً
     */
    public function getUserCart(int $userId): array
    {
        return Cache::remember(
            self::KEY_USER_CART . $userId,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($userId) {
                Log::info("[Cache MISS] جلب سلة المستخدم #{$userId} من DB");
                return OrderItem::where('user_id', $userId)
                    ->where('status', 'in_cart')
                    ->with('product')
                    ->get()
                    ->toArray();
            }
        );
    }

    /**
     * إبطال كاش السلة عند أي تعديل
     * يُستدعى عند: إضافة منتج، حذف منتج، إتمام الطلب
     */
    public function invalidateCart(int $userId): void
    {
        Cache::forget(self::KEY_USER_CART . $userId);
        Log::info("[Cache INVALIDATED] سلة المستخدم #{$userId}");
    }
}