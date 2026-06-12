<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderItemRequest;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\CartCacheService;
use Illuminate\Http\Request;

class orderItemController extends Controller
{
    public function __construct(
        private CartCacheService $cartCacheService,
    ) {
    }

    // ======================================================
    // إضافة لSلة - مع Cache Invalidation (المتطلب 6)
    // ======================================================

    public function addtoCart(OrderItemRequest $request)
    {
        $quantity = $request->input('quantity');
        $product = Product::findOrFail($request->input('product_id'));
        $user = $request->user();

        if ($product->avail_quantity < $quantity) {
            return response()->json(['message' => 'الكمية غير متوفرة'], 400);
        }

        $existing = OrderItem::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('status', 'in_cart')
            ->first();

        if ($existing) {
            $existing->quantity += $quantity;
            $existing->save();
        } else {
            OrderItem::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $request->input('price'),
                'status' => 'in_cart',
            ]);
        }

        $product->avail_quantity -= $quantity;
        $product->save();

        // إبطال كاش السلة لأنها تغيّرت
        $this->cartCacheService->invalidateCart($user->id);

        return response()->json(['message' => 'تم إضافة المنتج للسلة'], 200);
    }

    // ======================================================
    // حذف من السلة - مع Cache Invalidation (المتطلب 6)
    // ======================================================

    public function removeFromCart(Request $request, $id)
    {
        $user = $request->user();
        $orderItem = OrderItem::findOrFail($id);
        $product = $orderItem->product;

        $product->avail_quantity += $orderItem->quantity;
        $product->save();
        $orderItem->delete();

        // إبطال كاش السلة
        $this->cartCacheService->invalidateCart($user->id);

        return response()->json(['message' => 'تم الحذف من السلة'], 200);
    }

    // ======================================================
    // عرض السلة - مع Cache (المتطلب 6)
    // ======================================================

    public function showCart(Request $request)
    {
        $startTime = microtime(true);

        $cartItems = $this->cartCacheService->getUserCart($request->user()->id);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        return response()->json([
            'data' => $cartItems,
            '_meta' => ['response_ms' => $duration],
        ]);
    }

    public function index()
    {
        return response()->json(OrderItem::all());
    }
}