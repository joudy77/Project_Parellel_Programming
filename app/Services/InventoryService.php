<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class InventoryService
{

    const LOCK_TTL_SECONDS = 10;



    public function reduceStockOptimistic(int $productId, int $quantity, int $maxRetries = 3): array
    {
        $attempt = 0;

        while ($attempt < $maxRetries) {
            $attempt++;

            $lockKey = "inventory:lock:product:{$productId}";

            $lock = Cache::lock($lockKey, self::LOCK_TTL_SECONDS);

            if (!$lock->get()) {
                Log::warning("[Distributed Lock] فشل الحصول على القفل للمنتج #{$productId} | المحاولة: {$attempt}");
                usleep(50000 * $attempt); 
                continue;
            }

            try {
                $product = Product::find($productId);

                if (!$product) {
                    return ['success' => false, 'message' => 'المنتج غير موجود', 'attempts' => $attempt];
                }

                if ($product->avail_quantity < $quantity) {
                    return ['success' => false, 'message' => 'الكمية غير كافية في المخزون', 'attempts' => $attempt];
                }

                $currentVersion = $product->version;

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


    public function reduceStockPessimistic(int $productId, int $quantity): array
    {
        $lockKey = "inventory:lock:product:{$productId}";

        $lock = Cache::lock($lockKey, self::LOCK_TTL_SECONDS);

        if (!$lock->block(5)) {
            Log::error("[Distributed Lock] timeout للمنتج #{$productId}");
            return ['success' => false, 'message' => 'النظام مشغول، حاول مجدداً', 'lock_type' => 'redis_distributed_pessimistic'];
        }

        try {
            return DB::transaction(function () use ($productId, $quantity) {
                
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
            $lock->release();
        }
    }

 
    public function isProductLocked(int $productId): bool
    {
        $lockKey = "inventory:lock:product:{$productId}";
        $lock = Cache::lock($lockKey, 1);

        if ($lock->get()) {
            $lock->release();
            return false; 
        }

        return true;
    }
}