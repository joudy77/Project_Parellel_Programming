<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderItemRequest;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;

class orderItemController extends Controller
{
    /**
     * إضافة منتج للسلة — لا يؤثر على المخزون!
     */
    public function addtoCart(OrderItemRequest $request)
    {
        $product = Product::findOrFail($request->product_id);
        
        // ✅ فقط تحقق من توفر المخزون — لا تنقص!
        if ($product->avail_quantity < $request->quantity) {
            return response()->json([
                'message' => 'Not enough quantity available',
                'available' => $product->avail_quantity,
                'requested' => $request->quantity
            ], 400);
        }

        // البحث عن نفس المنتج في السلة
        $existingItem = OrderItem::where('user_id', $request->user()->id)
            ->where('product_id', $request->product_id)
            ->where('status', 'in_cart')
            ->first();

        if ($existingItem) {
            $newQuantity = $existingItem->quantity + $request->quantity;
            if ($product->avail_quantity < $newQuantity) {
                return response()->json([
                    'message' => 'Total quantity in cart exceeds available stock',
                    'available' => $product->avail_quantity,
                    'in_cart' => $existingItem->quantity,
                    'requested' => $request->quantity
                ], 400);
            }

            $existingItem->update([
                'quantity' => $newQuantity,
                'quant_price' => $newQuantity * $existingItem->price
            ]);
            
            return response()->json([
                'message' => 'Quantity updated in cart',
                'item' => $existingItem
            ], 200);
        }

        $orderItem = OrderItem::create([
            'user_id' => $request->user()->id,
            'order_id' => null, // في السلة
            'product_id' => $request->product_id,
            'quantity' => $request->quantity,
            'price' => $product->price,
            'quant_price' => $request->quantity * $product->price,
            'status' => 'in_cart'
        ]);

        return response()->json([
            'message' => 'Product added to cart',
            'item' => $orderItem
        ], 201);
    }

    /**
     * إزالة من السلة — لا يؤثر على المخزون!
     */
    public function removeFromCart(Request $request, $id)
    {
        $orderItem = OrderItem::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'in_cart')
            ->firstOrFail();

        $orderItem->delete();

        return response()->json([
            'message' => 'Product removed from cart'
        ], 200);
    }

    /**
     * تعديل كمية عنصر في السلة
     */
    public function updateCartItem(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        $orderItem = OrderItem::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'in_cart')
            ->with('product')
            ->firstOrFail();

        $product = Product::find($orderItem->product_id);

        if ($product->avail_quantity < $request->quantity) {
            return response()->json([
                'message' => 'Not enough quantity available',
                'available' => $product->avail_quantity
            ], 400);
        }

        $orderItem->update([
            'quantity' => $request->quantity,
            'quant_price' => $request->quantity * $orderItem->price
        ]);

        return response()->json([
            'message' => 'Cart item updated',
            'item' => $orderItem
        ]);
    }

    /**
     * عرض السلة مع التحقق من صلاحية المخزون
     */
    public function showCart(Request $request)
    {
        $cartItems = OrderItem::where('user_id', $request->user()->id)
            ->where('status', 'in_cart')
            ->with('product')
            ->get();

        // ✅ تحقق من أن المخزون لا يزال كافياً
        $warnings = [];
        foreach ($cartItems as $item) {
            if ($item->product->avail_quantity < $item->quantity) {
                $warnings[] = [
                    'item_id' => $item->id,
                    'product' => $item->product->name,
                    'requested' => $item->quantity,
                    'available' => $item->product->avail_quantity,
                    'message' => 'Stock decreased since added to cart'
                ];
            }
        }

        $total = $cartItems->sum('quant_price');

        return response()->json([
            'items' => $cartItems,
            'total' => $total,
            'count' => $cartItems->count(),
            'warnings' => $warnings,
            'can_checkout' => empty($warnings)
        ], 200);
    }

    /**
     * تفريغ السلة
     */
    public function clearCart(Request $request)
    {
        OrderItem::where('user_id', $request->user()->id)
            ->where('status', 'in_cart')
            ->delete();

        return response()->json([
            'message' => 'Cart cleared'
        ], 200);
    }
}