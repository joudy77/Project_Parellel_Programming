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

    // ======================================================
    // عرض كل الطلبات - مع Cache (المتطلب 6)
    // ======================================================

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

    // ======================================================
    // عرض طلب واحد - مع Cache (المتطلب 6)
    // ======================================================

    public function show($id)
    {
        $order = $this->orderCacheService->getOrderById((int) $id);

        if (!$order) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }

        return response()->json(['data' => $order]);
    }

    // ======================================================
    // عرض طلبات المستخدم - مع Cache (المتطلب 6)
    // ======================================================

    public function userOrders(Request $request)
    {
        $orders = $this->orderCacheService->getUserOrders($request->user()->id);

        return response()->json(['data' => $orders]);
    }

    // ======================================================
    // إنشاء طلب - ACID + Distributed Lock + Cache Invalidation
    // المتطلبات 7 + 8 + 6
    // ======================================================

    public function store(OrderRequest $request)
    {
        $user = $request->user();
        $lockType = $request->query('lock', 'optimistic');

        $cartItems = OrderItem::where('user_id', $user->id)
            ->where('status', 'in_cart')
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'السلة فارغة'], 400);
        }

        $lockResults = [];

        try {
            // المتطلب 8: DB::transaction يضمن ACID
            // إذا فشلت أي خطوة → كل شي يُرجع (Rollback)
            $order = DB::transaction(function () use ($user, $cartItems, $lockType, &$lockResults) {

                $totalPrice = $cartItems->sum(fn($item) => $item->quantity * $item->price);

                // الخطوة 1: إنشاء الطلب
                $order = Order::create([
                    'user_id' => $user->id,
                    'total_price' => $totalPrice,
                    'status' => 'pending',
                ]);

                foreach ($cartItems as $item) {

                    // الخطوة 2: تخفيض المخزون بالـ Distributed Lock (المتطلب 7)
                    $result = $lockType === 'pessimistic'
                        ? $this->inventoryService->reduceStockPessimistic($item->product_id, $item->quantity)
                        : $this->inventoryService->reduceStockOptimistic($item->product_id, $item->quantity);

                    $lockResults[] = [
                        'product_id' => $item->product_id,
                        'result' => $result,
                    ];

                    if (!$result['success']) {
                        // فشل → throw = Rollback تلقائي لكل شي
                        throw new \Exception($result['message']);
                    }

                    // الخطوة 3: تحويل الكارت لطلب
                    $item->update([
                        'order_id' => $order->id,
                        'status' => 'ordered',
                    ]);
                }

                Log::info("[Order + ACID + Distributed Lock] #{$order->id} | Lock: {$lockType}");
                return $order;
            });

            // إبطال الكاش بعد النجاح (المتطلب 6)
            $this->orderCacheService->invalidateUserOrders($user->id);

            return response()->json([
                'message' => 'تم إنشاء الطلب بنجاح',
                'data' => $order,
                '_meta' => [
                    'lock_type' => $lockType,
                    'lock_results' => $lockResults,
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error("[Order Rollback] " . $e->getMessage());

            return response()->json([
                'message' => 'فشل الطلب - تم الـ Rollback: ' . $e->getMessage(),
                'lock_results' => $lockResults,
            ], 422);
        }
    }

    // ======================================================
    // حذف طلب - مع Cache Invalidation
    // ======================================================

    public function destroy(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $userId = $order->user_id;
        $order->delete();

        $this->orderCacheService->invalidateOrder((int) $id, $userId);

        return response()->json(null, 204);
    }
}