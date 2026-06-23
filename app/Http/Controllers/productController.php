<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


class productController extends Controller
{
    public function __construct(
        private ProductCacheService $cacheService
    ) {
    }

  
    public function showProducts(Request $request)
    {
        $startTime = microtime(true);

        $useNoCache = $request->query('no_cache') === 'true';

        if ($useNoCache) {

            $products = Product::orderBy('created_at', 'desc')->limit(50)->get();

            $source = 'DATABASE';

        } else {

            $products = $this->cacheService->getAllProducts();

            $source = 'CACHE';

        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);


        return response()->json([
            'data' => $products,
            'count' => count($products),

            '_meta' => [
                'source' => $source,
                'response_ms' => $duration,
                'worker_pid' => getmypid(),
            ]
        ], 200);
    }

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

    public function topProducts()
    {
        $products = $this->cacheService->getTopProducts(5);

        return response()->json([
            'data' => $products,
            'note' => 'المنتجات الأكثر مبيعاً - مخزنة في الكاش لتجنب الاستعلامات المكلفة',
        ], 200);
    }


    public function addProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'avail_quantity' => 'required|integer|min:0',
        ]);

        $product = Product::create($validated);

        $this->cacheService->invalidateAll();

        Log::info("[Product Added] المنتج #{$product->id} أُضيف وتم إبطال الكاش");

        return response()->json([
            'message' => 'تم إضافة المنتج بنجاح',
            'data' => $product,
        ], 201);
    }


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

        $this->cacheService->invalidateProduct((int) $id);

        return response()->json([
            'message' => 'تم تحديث المنتج وإبطال الكاش',
            'data' => $product->fresh(),
        ], 200);
    }


    public function deleteProduct($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'المنتج غير موجود'], 404);
        }

        $product->delete();

        $this->cacheService->invalidateProduct((int) $id);

        Log::info("[Product Deleted] المنتج #{$id} حُذف وتم إبطال الكاش");

        return response()->json([
            'message' => 'تم حذف المنتج وإبطال الكاش بنجاح',
        ], 200);
    }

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


    public function clearCache()
    {
        $this->cacheService->invalidateAll();

        return response()->json([
            'message' => 'تم مسح الكاش - الطلب التالي سيجلب من DB',
        ], 200);
    }
}