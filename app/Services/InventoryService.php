<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * InventoryService
 * المتطلب 7: Distributed Locking عبر Redis
 * ============================================
 * الفرق الجوهري عن Database Lock:
 *
 * Database Lock (lockForUpdate):
 *   - يقفل صف واحد في DB
 *   - يعمل فقط داخل نفس الـ DB connection
 *
 * Redis Distributed Lock (Cache::lock):
 *   - يقفل العملية على مستوى التطبيق كله
 *   - يعمل حتى مع أكثر من سيرفر (Distributed System)
 *   - أسرع لأنه في الذاكرة مو على القرص
 *   - مناسب للمتطلب 5 (Load Distribution)
 */
class InventoryService
{
    // مدة القفل بالثواني - بعدها يُفك تلقائياً
    const LOCK_TTL_SECONDS = 10;

    // ======================================================
    // Optimistic Locking مع Redis Distributed Lock
    // ======================================================

    /**
     * reduceStockOptimistic
     *
     * يجمع بين:
     * 1. Redis Distributed Lock → يمنع الدخول المتزامن
     * 2. Version Check → يتحقق إن البيانات لم تتغير
     * 3. Retry Logic → يعيد المحاولة عند التعارض
     *
     * نقطة المزامنة: Cache::lock يضمن أن عملية واحدة فقط
     * تعدّل مخزون نفس المنتج في نفس اللحظة
     */
    public function reduceStockOptimistic(int $productId, int $quantity, int $maxRetries = 3): array
    {
        $attempt = 0;

        while ($attempt < $maxRetries) {
            $attempt++;

            // مفتاح القفل فريد لكل منتج
            $lockKey = "inventory:lock:product:{$productId}";

            // طلب Redis Distributed Lock
            $lock = Cache::lock($lockKey, self::LOCK_TTL_SECONDS);

            if (!$lock->get()) {
                // فشل الحصول على القفل = منتج آخر يعدّله الآن
                Log::warning("[Distributed Lock] فشل الحصول على القفل للمنتج #{$productId} | المحاولة: {$attempt}");
                usleep(50000 * $attempt); // 50ms, 100ms, 150ms
                continue;
            }

            try {
                // حصلنا على القفل - اقرأ البيانات الحالية
                $product = Product::find($productId);

                if (!$product) {
                    return ['success' => false, 'message' => 'المنتج غير موجود', 'attempts' => $attempt];
                }

                if ($product->avail_quantity < $quantity) {
                    return ['success' => false, 'message' => 'الكمية غير كافية في المخزون', 'attempts' => $attempt];
                }

                $currentVersion = $product->version;

                // تحديث مع التحقق من الـ version (Optimistic Check)
                $updated = DB::table('products')
                    ->where('id', $productId)
                    ->where('version', $currentVersion)
                    ->where('avail_quantity', '>=', $quantity)
                    ->update([
                        'avail_quantity' => $product->avail_quantity - $quantity,
                        'version' => $currentVersion + 1,
                        'updated_at' => now(),
                    ]);

                if ($updated) {
                    Log::info("[Distributed Lock + Optimistic] المنتج #{$productId} | version: {$currentVersion}→" . ($currentVersion + 1) . " | المحاولة: {$attempt}");
                    return [
                        'success' => true,
                        'message' => 'تم تخفيض المخزون بنجاح',
                        'attempts' => $attempt,
                        'lock_type' => 'redis_distributed_optimistic',
                        'version' => $currentVersion + 1,
                    ];
                }

                Log::warning("[Distributed Lock] تعارض في الـ version للمنتج #{$productId}");

            } finally {
                // افك القفل دائماً حتى عند الخطأ
                $lock->release();
            }

            usleep(30000 * $attempt);
        }

        return [
            'success' => false,
            'message' => "فشل بعد {$maxRetries} محاولات - ضغط تزامن عالي",
            'attempts' => $attempt,
        ];
    }

    // ======================================================
    // Pessimistic Locking مع Redis Distributed Lock
    // ======================================================

    /**
     * reduceStockPessimistic
     *
     * يجمع بين:
     * 1. Redis Distributed Lock → يقفل على مستوى التطبيق
     * 2. DB::transaction → يضمن ACID
     * 3. lockForUpdate → قفل إضافي على مستوى DB
     *
     * مزدوج القفل = أقوى حماية ممكنة
     * مناسب للمنتجات عالية الطلب
     */
    public function reduceStockPessimistic(int $productId, int $quantity): array
    {
        $lockKey = "inventory:lock:product:{$productId}";

        // Redis Distributed Lock أولاً
        $lock = Cache::lock($lockKey, self::LOCK_TTL_SECONDS);

        if (!$lock->block(5)) {
            // انتظر 5 ثواني للحصول على القفل
            Log::error("[Distributed Lock] timeout للمنتج #{$productId}");
            return ['success' => false, 'message' => 'النظام مشغول، حاول مجدداً', 'lock_type' => 'redis_distributed_pessimistic'];
        }

        try {
            return DB::transaction(function () use ($productId, $quantity) {
                // قفل DB إضافي داخل Redis Lock
                $product = Product::lockForUpdate()->find($productId);

                if (!$product) {
                    return ['success' => false, 'message' => 'المنتج غير موجود', 'lock_type' => 'redis_distributed_pessimistic'];
                }

                if ($product->avail_quantity < $quantity) {
                    return ['success' => false, 'message' => 'الكمية غير كافية في المخزون', 'lock_type' => 'redis_distributed_pessimistic'];
                }

                $product->avail_quantity -= $quantity;
                $product->version += 1;
                $product->save();

                Log::info("[Distributed Lock + Pessimistic] المنتج #{$productId} | المخزون الجديد: {$product->avail_quantity}");

                return [
                    'success' => true,
                    'message' => 'تم تخفيض المخزون بنجاح',
                    'lock_type' => 'redis_distributed_pessimistic',
                    'version' => $product->version,
                ];
            });
        } finally {
            // افك القفل دائماً
            $lock->release();
        }
    }

    // ======================================================
    // فحص القفل - للعرض التجريبي
    // ======================================================

    /**
     * isProductLocked
     * يُستخدم في العرض لإثبات أن القفل يعمل
     */
    public function isProductLocked(int $productId): bool
    {
        $lockKey = "inventory:lock:product:{$productId}";
        $lock = Cache::lock($lockKey, 1);

        if ($lock->get()) {
            $lock->release();
            return false; // القفل متاح = المنتج مو مقفول
        }

        return true; // القفل محجوز = المنتج مقفول حالياً
    }
}