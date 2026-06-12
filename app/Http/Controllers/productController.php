<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * productController
 * 
 * المتطلب 6: Distributed Caching
 * ================================
 * كل عملية قراءة تمر عبر ProductCacheService أولاً.
 * كل عملية كتابة (إضافة/تعديل/حذف) تُبطل الكاش تلقائياً.
 * 
 * تدفق البيانات:
 *   [Request] → [Controller] → [CacheService] → (Cache HIT) → [Response]
 *                                             ↘ (Cache MISS) → [DB] → [Cache] → [Response]
 */
class productController extends Controller
{
    public function __construct(
        private ProductCacheService $cacheService
    ) {
    }

    // ======================================================
    // عرض كل المنتجات - مع Cache
    // ======================================================

    /**
     * showProducts
     * 
     * نقطة المزامنة: Cache::remember يضمن أن استعلام DB
     * يُنفَّذ مرة واحدة فقط حتى لو جاءت 100 طلب متزامن
     * (المتطلب 6 + يدعم المتطلب 9)
     */
    public function showProducts(Request $request)
    {
        $startTime = microtime(true);

        // هل الكاش ممسوح قسراً؟ (للاختبار قبل/بعد)
        if ($request->query('no_cache') === 'true') {
            // وضع اختبار: تجاوز الكاش مباشرة للـ DB
            Log::info('[Benchmark] طلب مباشر من DB بدون كاش');
            $products = Product::orderBy('created_at', 'desc')->get();
            $source = 'DATABASE (no_cache mode)';
        } else {
            $products = $this->cacheService->getAllProducts();
            $source = 'CACHE/DATABASE';
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        return response()->json([
            'data' => $products,
            'count' => count($products),
            // معلومات للـ Benchmarking - المتطلب 10
            '_meta' => [
                'source' => $source,
                'response_ms' => $duration,
                'cache_status' => $this->cacheService->getCacheStatus(),
            ]
        ], 200);
    }

    // ======================================================
    // عرض منتج واحد - مع Cache
    // ======================================================

    public function showProduct(Request $request, $id)
    {
        $startTime = microtime(true);

        $product = $this->cacheService->getProductById((int) $id);

        if (!$product) {
            return response()->json(['message' => 'المنتج غير موجود'], 404);
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        return response()->json([
            'data' => $product,
            '_meta' => [
                'response_ms' => $duration,
            ]
        ], 200);
    }

    // ======================================================
    // عرض المنتجات الأكثر طلباً - مع Cache
    // ======================================================

    public function topProducts()
    {
        $products = $this->cacheService->getTopProducts(5);

        return response()->json([
            'data' => $products,
            'note' => 'المنتجات الأكثر مبيعاً - مخزنة في الكاش لتجنب الاستعلامات المكلفة',
        ], 200);
    }

    // ======================================================
    // إضافة منتج - مع Cache Invalidation
    // ======================================================

    public function addProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'avail_quantity' => 'required|integer|min:0',
        ]);

        $product = Product::create($validated);

        // إبطال الكاش لأن القائمة تغيّرت
        $this->cacheService->invalidateAll();

        Log::info("[Product Added] المنتج #{$product->id} أُضيف وتم إبطال الكاش");

        return response()->json([
            'message' => 'تم إضافة المنتج بنجاح',
            'data' => $product,
        ], 201);
    }

    // ======================================================
    // تعديل منتج - مع Cache Invalidation
    // ======================================================

    public function updateProduct(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'المنتج غير موجود'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'description' => 'nullable|string',
            'avail_quantity' => 'sometimes|integer|min:0',
        ]);

        $product->update($validated);

        // إبطال كاش هذا المنتج + القوائم
        $this->cacheService->invalidateProduct((int) $id);

        return response()->json([
            'message' => 'تم تحديث المنتج وإبطال الكاش',
            'data' => $product->fresh(),
        ], 200);
    }

    // ======================================================
    // حذف منتج - مع Cache Invalidation
    // ======================================================

    public function deleteProduct($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'المنتج غير موجود'], 404);
        }

        $product->delete();

        // إبطال الكاش
        $this->cacheService->invalidateProduct((int) $id);

        Log::info("[Product Deleted] المنتج #{$id} حُذف وتم إبطال الكاش");

        return response()->json([
            'message' => 'تم حذف المنتج وإبطال الكاش بنجاح',
        ], 200);
    }

    // ======================================================
    // حالة الكاش - للتقرير والـ Benchmarking
    // ======================================================

    /**
     * cacheStatus
     * 
     * Endpoint مخصص لعرض حالة الكاش في الوقت الحقيقي.
     * مفيد جداً في العرض التجريبي والمتطلب 10
     */
    public function cacheStatus()
    {
        return response()->json([
            'cache_info' => $this->cacheService->getCacheStatus(),
            'instruction' => [
                'test_with_cache' => 'GET /api/showProducts',
                'test_without_cache' => 'GET /api/showProducts?no_cache=true',
                'clear_cache' => 'POST /api/clearProductCache',
            ]
        ], 200);
    }

    // ======================================================
    // مسح الكاش يدوياً - للاختبار
    // ======================================================

    public function clearCache()
    {
        $this->cacheService->invalidateAll();

        return response()->json([
            'message' => 'تم مسح الكاش - الطلب التالي سيجلب من DB',
        ], 200);
    }
}