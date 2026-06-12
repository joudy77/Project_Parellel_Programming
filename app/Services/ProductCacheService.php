<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ProductCacheService
 * 
 * المتطلب 6: Distributed Caching
 * ================================
 * هذه الخدمة تطبق طبقة التخزين المؤقت (Cache Layer) بين
 * الـ Controller وقاعدة البيانات.
 * 
 * الفكرة:
 *   1. عند طلب المنتجات → ابحث في الكاش أولاً
 *   2. إذا موجود (Cache HIT)  → أرجع من الكاش مباشرة (سريع جداً)
 *   3. إذا غير موجود (Cache MISS) → استعلم من DB وخزّن في الكاش
 *   4. عند تعديل/حذف منتج → أبطل الكاش (Cache Invalidation)
 * 
 * CACHE_STORE=database في .env → يخزن في جدول cache بالـ MySQL
 * يمكن تغييره لـ redis بسطر واحد في .env فقط
 */
class ProductCacheService
{
    // ======================================================
    // مفاتيح الكاش (Cache Keys)
    // ======================================================

    /** مفتاح قائمة كل المنتجات */
    const KEY_ALL_PRODUCTS = 'products:all';

    /** مفتاح منتج واحد - يتضمن الـ ID */
    const KEY_SINGLE_PRODUCT = 'products:single:';

    /** مفتاح المنتجات الأكثر طلباً */
    const KEY_TOP_PRODUCTS = 'products:top';

    /** مدة الكاش بالدقائق */
    const TTL_MINUTES = 10;

    // ======================================================
    // جلب كل المنتجات مع الكاش
    // ======================================================

    /**
     * getAllProducts
     * 
     * يجلب كل المنتجات من الكاش إذا متوفرة،
     * وإذا لا يستعلم من DB ويخزّن النتيجة.
     * 
     * نقطة المزامنة: Cache::remember يعمل كـ atomic operation
     * تمنع تنفيذ الاستعلام أكثر من مرة عند الطلبات المتزامنة
     */
    public function getAllProducts(): array
    {
        $startTime = microtime(true);

        $result = Cache::remember(
            self::KEY_ALL_PRODUCTS,
            now()->addMinutes(self::TTL_MINUTES),
            function () {
                // هذا السطر يُنفَّذ فقط عند Cache MISS
                Log::info('[Cache MISS] جلب كل المنتجات من قاعدة البيانات');
                return Product::orderBy('created_at', 'desc')->get()->toArray();
            }
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        // تسجيل مصدر البيانات للمقارنة في التقرير
        $source = Cache::has(self::KEY_ALL_PRODUCTS) ? 'CACHE' : 'DATABASE';
        Log::info("[Cache] getAllProducts | المصدر: {$source} | الزمن: {$duration}ms");

        return $result;
    }

    // ======================================================
    // جلب منتج واحد مع الكاش
    // ======================================================

    /**
     * getProductById
     * 
     * يجلب منتجاً واحداً بالـ ID من الكاش أو DB
     */
    public function getProductById(int $id): ?array
    {
        $cacheKey = self::KEY_SINGLE_PRODUCT . $id;
        $startTime = microtime(true);

        $result = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($id) {
                Log::info("[Cache MISS] جلب المنتج #{$id} من قاعدة البيانات");
                $product = Product::find($id);
                return $product ? $product->toArray() : null;
            }
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        Log::info("[Cache] getProductById #{$id} | الزمن: {$duration}ms");

        return $result;
    }

    // ======================================================
    // جلب المنتجات الأكثر طلباً
    // ======================================================

    /**
     * getTopProducts
     * 
     * يجلب أعلى 5 منتجات من حيث الكمية المباعة (order_items).
     * هذا الاستعلام مكلف → الكاش ضروري هنا
     */
    public function getTopProducts(int $limit = 5): array
    {
        return Cache::remember(
            self::KEY_TOP_PRODUCTS,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($limit) {
                Log::info('[Cache MISS] حساب المنتجات الأكثر طلباً من DB');
                return Product::withCount([
                    'orderItems as total_sold' => function ($q) {
                        $q->whereHas('order', fn($o) => $o->where('status', 'completed'));
                    }
                ])
                    ->orderByDesc('total_sold')
                    ->limit($limit)
                    ->get()
                    ->toArray();
            }
        );
    }

    // ======================================================
    // إبطال الكاش (Cache Invalidation)
    // ======================================================

    /**
     * invalidateProduct
     * 
     * يُستدعى عند إضافة/تعديل/حذف منتج.
     * يمسح كاش المنتج المحدد + كاش القائمة الكاملة
     * 
     * سبب الأهمية: لو ما أبطلنا الكاش، المستخدمون سيشوفون
     * بيانات قديمة (Stale Data) رغم إن DB اتحدّث
     */
    public function invalidateProduct(int $id): void
    {
        Cache::forget(self::KEY_SINGLE_PRODUCT . $id); // كاش المنتج الواحد
        Cache::forget(self::KEY_ALL_PRODUCTS);          // كاش القائمة الكاملة
        Cache::forget(self::KEY_TOP_PRODUCTS);          // كاش الأكثر مبيعاً

        Log::info("[Cache INVALIDATED] تم مسح كاش المنتج #{$id} وكل القوائم");
    }

    /**
     * invalidateAll
     * 
     * مسح كامل للكاش - يُستخدم عند العمليات الجماعية
     */
    public function invalidateAll(): void
    {
        Cache::forget(self::KEY_ALL_PRODUCTS);
        Cache::forget(self::KEY_TOP_PRODUCTS);
        Log::info('[Cache INVALIDATED ALL] تم مسح كاش كل المنتجات');
    }

    // ======================================================
    // إحصائيات الكاش (للتقرير والـ Benchmarking)
    // ======================================================

    /**
     * getCacheStatus
     * 
     * يُستخدم في endpoint خاص لعرض حالة الكاش في التقرير
     */
    public function getCacheStatus(): array
    {
        return [
            'all_products_cached' => Cache::has(self::KEY_ALL_PRODUCTS),
            'top_products_cached' => Cache::has(self::KEY_TOP_PRODUCTS),
            'cache_driver' => config('cache.default'),
            'ttl_minutes' => self::TTL_MINUTES,
            'description' => 'Cache HIT = بيانات من الكاش (سريع) | Cache MISS = بيانات من DB (بطيء نسبياً)',
        ];
    }
}