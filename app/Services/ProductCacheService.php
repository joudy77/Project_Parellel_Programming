<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProductCacheService
{
    const KEY_ALL_PRODUCTS = 'products:all';
    const KEY_SINGLE_PRODUCT = 'products:single:';
    const KEY_TOP_PRODUCTS = 'products:top';
    const TTL_MINUTES = 10;

    public function getAllProducts(): array
    {
        $requestId = request()->attributes->get('request_id', 'sys');
        $userId = request()->user()?->id ?? '---';
        $startTime = microtime(true);
        $isHit = Cache::has(self::KEY_ALL_PRODUCTS);

        $result = Cache::remember(
            self::KEY_ALL_PRODUCTS,
            now()->addMinutes(self::TTL_MINUTES),
            fn() => Product::orderBy('created_at', 'desc')->limit(50)->get()->toArray()
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';

        Log::info(
            "\n┌─ User #{$userId} [REQ:{$requestId}] ── GET /api/showProducts ─────────┐" .
            "\n│  Cache: {$status} | Time: {$duration}ms | Items: " . count($result) . " | PID: " . getmypid() .
            "\n└────────────────────────────────────────────────────────────────────────┘"
        );

        return $result;
    }

    public function getProductById(int $id): ?array
    {
        $userId = request()->user()?->id ?? '---';
        $cacheKey = self::KEY_SINGLE_PRODUCT . $id;
        $startTime = microtime(true);
        $isHit = Cache::has($cacheKey);

        $result = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($id) {
                $product = Product::find($id);
                return $product ? $product->toArray() : null;
            }
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';

        Log::info(
            "\n┌─ User #{$userId} ── GET /api/showProduct/{$id} ───────────────────────┐" .
            "\n│  Cache: {$status} | Time: {$duration}ms | Product: #{$id}" .
            "\n└────────────────────────────────────────────────────────────────────────┘"
        );

        return $result;
    }

    public function getTopProducts(int $limit = 5): array
    {
        $userId = request()->user()?->id ?? '---';
        $startTime = microtime(true);
        $isHit = Cache::has(self::KEY_TOP_PRODUCTS);

        $result = Cache::remember(
            self::KEY_TOP_PRODUCTS,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($limit) {
                return Product::withCount([
                    'orderItems as total_sold' => function ($q) {
                        $q->whereHas('order', fn($o) => $o->where('status', 'completed'));
                    }
                ])->orderByDesc('total_sold')->limit($limit)->get()->toArray();
            }
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';

        Log::info(
            "\n┌─ User #{$userId} ── GET /api/topProducts ──────────────────────────────┐" .
            "\n│  Cache: {$status} | Time: {$duration}ms | Top: " . count($result) . " products" .
            "\n└────────────────────────────────────────────────────────────────────────┘"
        );

        return $result;
    }

    public function invalidateProduct(int $id): void
    {
        Cache::forget(self::KEY_SINGLE_PRODUCT . $id);
        Cache::forget(self::KEY_ALL_PRODUCTS);
        Cache::forget(self::KEY_TOP_PRODUCTS);
        Log::info("[Cache INVALIDATED] product:#{$id} + all product lists cleared");
    }

    public function invalidateAll(): void
    {
        Cache::forget(self::KEY_ALL_PRODUCTS);
        Cache::forget(self::KEY_TOP_PRODUCTS);
        Log::info('[Cache INVALIDATED ALL] all product cache cleared');
    }

    public function getCacheStatus(): array
    {
        return [
            'all_products_cached' => Cache::has(self::KEY_ALL_PRODUCTS),
            'top_products_cached' => Cache::has(self::KEY_TOP_PRODUCTS),
            'cache_driver' => config('cache.default'),
            'ttl_minutes' => self::TTL_MINUTES,
            'note' => 'Cache HIT = served from Redis (fast) | Cache MISS = fetched from DB (slower)',
        ];
    }
}