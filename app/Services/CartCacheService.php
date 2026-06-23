<?php

namespace App\Services;

use App\Models\OrderItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CartCacheService
{
    const KEY_USER_CART = 'cart:user:';
    const TTL_MINUTES = 3;

    public function getUserCart(int $userId): array
    {
        $cacheKey = self::KEY_USER_CART . $userId;
        $startTime = microtime(true);
        $isHit = Cache::has($cacheKey);

        $result = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($userId) {
         
            }
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';
        Log::info('');
        Log::info("┌─ User #{$userId} ── GET /api/showCart ────────────────────────┐");
        Log::info("│  Cache: {$status} | Time: {$duration}ms | Items: " . count($result ?? []));
        Log::info("└──────────────────────────────────────────────────────────────┘");
        Log::info('');
    

        return $result ?? []; 
    }

    public function invalidateCart(int $userId): void
    {
        Cache::forget(self::KEY_USER_CART . $userId);
        Log::info("[Cache INVALIDATED] cart:user:{$userId}");
    }
}