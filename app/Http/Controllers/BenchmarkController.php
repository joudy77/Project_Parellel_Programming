<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BenchmarkController extends Controller
{
    private const ITERATIONS = 5;

    public function run(Request $request)
    {
        $userId = $request->user()->id;
        $results = [];

        $results['showProducts'] = $this->measure(
            'products:all',
            10,
            fn() => Product::orderBy('created_at', 'desc')->limit(50)->get()->toArray()
        );

        $results['showOrders'] = $this->measure(
            'orders:all',
            5,
            fn() => Order::with('items')->get()->toArray()
        );

        $results['topProducts'] = $this->measure(
            'products:top',
            10,
            fn() => Product::withCount([
                'orderItems as total_sold' => function ($q) {
                    $q->whereHas('order', fn($o) => $o->where('status', 'completed'));
                }
            ])->orderByDesc('total_sold')->limit(5)->get()->toArray()
        );

        $results['showCart'] = $this->measure(
            "cart:user:{$userId}",
            3,
            fn() => OrderItem::where('user_id', $userId)
                ->where('status', 'in_cart')
                ->with('product')
                ->get()
                ->toArray()
        );

        $results['myOrders'] = $this->measure(
            "orders:user:{$userId}",
            5,
            fn() => Order::where('user_id', $userId)
                ->with('items')
                ->get()
                ->toArray()
        );

        $bottleneck = collect($results)->sortByDesc('without_cache_ms')->keys()->first();

        return response()->json([
            'title' => 'NFR10 - Benchmarking & Bottleneck Report',
            'generated_at' => now()->toDateTimeString(),
            'iterations_per_test' => self::ITERATIONS,
            'tested_user_id' => $userId,
            'results' => $results,
            'bottleneck' => [
                'endpoint' => $bottleneck,
                'reason' => "أبطأ عملية بدون كاش: {$results[$bottleneck]['without_cache_ms']}ms (متوسط " . self::ITERATIONS . " محاولات)",
                'solution_applied' => 'Redis Distributed Caching (Requirement 6)',
                'improvement' => $results[$bottleneck]['improvement_percent'] . '%',
            ],
        ], 200);
    }

    private function measure(string $cacheKey, int $ttlMinutes, \Closure $query): array
    {
        $withoutTimes = [];
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            Cache::forget($cacheKey);
            $t1 = microtime(true);
            $query();
            $withoutTimes[] = (microtime(true) - $t1) * 1000;
        }
        $withoutCache = round(array_sum($withoutTimes) / count($withoutTimes), 2);

        Cache::remember($cacheKey, now()->addMinutes($ttlMinutes), $query);

        $withTimes = [];
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $t2 = microtime(true);
            Cache::get($cacheKey);
            $withTimes[] = (microtime(true) - $t2) * 1000;
        }
        $withCache = round(array_sum($withTimes) / count($withTimes), 2);

        $improvement = $withoutCache > 0
            ? round((($withoutCache - $withCache) / $withoutCache) * 100, 1)
            : 0;

        return [
            'without_cache_ms' => $withoutCache,
            'with_cache_ms' => $withCache,
            'improvement_percent' => $improvement,
        ];
    }
}