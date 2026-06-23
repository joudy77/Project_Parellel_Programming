<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\InventoryService;
use App\Services\OrderCacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class orderController extends Controller
{
    public function __construct(
        private InventoryService $inventoryService,
        private OrderCacheService $orderCacheService,
    ) {
    }

    public function index(Request $request)
    {
        $startTime = microtime(true);
        $orders = $this->orderCacheService->getAllOrders();
        $duration = round((microtime(true) - $startTime) * 1000, 2);

    

        return response()->json([
            'data' => $orders,
            '_meta' => ['response_ms' => $duration, 'source' => 'cache/db'],
        ]);
    }

    public function show($id)
    {
        $startTime = microtime(true);
        $order = $this->orderCacheService->getOrderById((int) $id);
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }


        return response()->json(['data' => $order]);
    }

    public function userOrders(Request $request)
    {
        $startTime = microtime(true);
        $orders = $this->orderCacheService->getUserOrders($request->user()->id);
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        return response()->json(['data' => $orders]);
    }

    public function store(OrderRequest $request)
    {
        $startTime = microtime(true);
        $user = $request->user();
        $lockType = $request->query('lock', 'optimistic');
        $useAcid = $request->query('acid', 'true') !== 'false';

        $cartItems = OrderItem::where('user_id', $user->id)
            ->where('status', 'in_cart')
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $lockResults = [];

 
        Log::info('');
        Log::info("┌─ User #{$user->id} ── POST /api/addOrder ─────────────────────┐");
        Log::info("│  Lock: {$lockType} | ACID: " . ($useAcid ? 'ON' : 'OFF'));
        try {
            if ($useAcid) {
                $order = DB::transaction(function () use ($user, $cartItems, $lockType, &$lockResults) {

                    $totalPrice = $cartItems->sum(fn($item) => $item->quantity * $item->price);

                    $order = Order::create([
                        'user_id' => $user->id,
                        'total_price' => $totalPrice,
                        'status' => 'pending',
                    ]);

                    foreach ($cartItems as $item) {
                        $result = $lockType === 'pessimistic'
                            ? $this->inventoryService->reduceStockPessimistic($item->product_id, $item->quantity)
                            : $this->inventoryService->reduceStockOptimistic($item->product_id, $item->quantity);

                        $lockResults[] = ['product_id' => $item->product_id, 'result' => $result];

                        if (!$result['success']) {
                            throw new \Exception($result['message']);
                        }

                        $item->update(['order_id' => $order->id, 'status' => 'ordered']);
                    }

                    return $order;
                });

            } else {
                $totalPrice = $cartItems->sum(fn($item) => $item->quantity * $item->price);

                $order = Order::create([
                    'user_id' => $user->id,
                    'total_price' => $totalPrice,
                    'status' => 'pending',
                ]);

                foreach ($cartItems as $item) {
                    $result = $lockType === 'pessimistic'
                        ? $this->inventoryService->reduceStockPessimistic($item->product_id, $item->quantity)
                        : $this->inventoryService->reduceStockOptimistic($item->product_id, $item->quantity);

                    $lockResults[] = ['product_id' => $item->product_id, 'result' => $result];

                    if (!$result['success']) {
                        Log::warning(sprintf(
                            "[ACID] NO-ACID WARNING | Order #%d created but stock update FAILED — this is the problem ACID solves",
                            $order->id
                        ));
                        break;
                    }

                    $item->update(['order_id' => $order->id, 'status' => 'ordered']);
                }
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::info("│  Order: #{$order->id} | Time: {$duration}ms | ✓ SUCCESS");
            Log::info("│  Cache: INVALIDATED (orders:user:{$user->id})");
            Log::info("└──────────────────────────────────────────────────────────────┘");
            Log::info('');
            $this->orderCacheService->invalidateUserOrders($user->id);

            return response()->json([
                'message' => 'Order created successfully',
                'data' => $order,
                '_meta' => [
                    'acid' => $useAcid,
                    'lock_type' => $lockType,
                    'lock_results' => $lockResults,
                    'response_ms' => $duration,
                ],
            ], 201);

        } catch (\Exception $e) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            Log::info("│  Time: {$duration}ms | ✗ ROLLBACK");
            Log::info("│  Reason: " . $e->getMessage());
            Log::info("└──────────────────────────────────────────────────────────────┘");
            Log::info('');
        
            return response()->json([
                'message' => 'Order failed - Rolled back: ' . $e->getMessage(),
                'lock_results' => $lockResults,
                'response_ms' => $duration,
            ], 422);
        }
    }

    public function destroy(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $userId = $order->user_id;
        $order->delete();

        $this->orderCacheService->invalidateOrder((int) $id, $userId);

        return response()->json(null, 204);
    }
}