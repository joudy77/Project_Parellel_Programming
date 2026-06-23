<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OrderCacheService
{
    const KEY_ALL_ORDERS = 'orders:all';
    const KEY_USER_ORDERS = 'orders:user:';
    const KEY_SINGLE_ORDER = 'orders:single:';
    const TTL_MINUTES = 5;

    public function getAllOrders(): array
    {
        $userId = request()->user()?->id ?? '---';
        $startTime = microtime(true);
        $isHit = Cache::has(self::KEY_ALL_ORDERS);

        $result = Cache::remember(
            self::KEY_ALL_ORDERS,
            now()->addMinutes(self::TTL_MINUTES),
            fn() => Order::with('items')->get()->toArray()
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';

        Log::info(
            "\n┌─ User #{$userId} ── GET /api/showOrders ───────────────────────────────┐" .
            "\n│  Cache: {$status} | Time: {$duration}ms | Orders: " . count($result) .
            "\n└────────────────────────────────────────────────────────────────────────┘"
        );

        return $result;
    }

    public function getUserOrders(int $userId): array
    {
        $cacheKey = self::KEY_USER_ORDERS . $userId;
        $startTime = microtime(true);
        $isHit = Cache::has($cacheKey);

        $result = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::TTL_MINUTES),
            fn() => Order::where('user_id', $userId)->with('items')->get()->toArray()
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';

        Log::info(
            "\n┌─ User #{$userId} ── GET /api/myOrders ────────────────────────────────┐" .
            "\n│  Cache: {$status} | Time: {$duration}ms | Orders: " . count($result) .
            "\n└────────────────────────────────────────────────────────────────────────┘"
        );

        return $result;
    }

    public function getOrderById(int $id): ?array
    {
        $userId = request()->user()?->id ?? '---';
        $startTime = microtime(true);
        $isHit = Cache::has(self::KEY_SINGLE_ORDER . $id);

        $result = Cache::remember(
            self::KEY_SINGLE_ORDER . $id,
            now()->addMinutes(self::TTL_MINUTES),
            function () use ($id) {
                $order = Order::with('items')->find($id);
                return $order ? $order->toArray() : null;
            }
        );

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        $status = $isHit ? 'HIT ' : 'MISS';

        Log::info(
            "\n┌─ User #{$userId} ── GET /api/showOrder/{$id} ─────────────────────────┐" .
            "\n│  Cache: {$status} | Time: {$duration}ms | Order: #{$id}" .
            "\n└────────────────────────────────────────────────────────────────────────┘"
        );

        return $result;
    }
    public function invalidateUserOrders(int $userId): void
    {
        Cache::forget(self::KEY_USER_ORDERS . $userId);
        Cache::forget(self::KEY_ALL_ORDERS);
        Log::info("[Cache INVALIDATED] orders:user:{$userId} + orders:all");
    }

    public function invalidateOrder(int $orderId, int $userId): void
    {
        Cache::forget(self::KEY_SINGLE_ORDER . $orderId);
        Cache::forget(self::KEY_USER_ORDERS . $userId);
        Cache::forget(self::KEY_ALL_ORDERS);
        Log::info("[Cache INVALIDATED] orders:single:{$orderId} + orders:user:{$userId}");
    }
}