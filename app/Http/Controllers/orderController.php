<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class orderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items.product')
            ->latest()
            ->get();
        return response()->json($orders);
    }

    public function show($id)
    {
        $order = Order::with('items.product')->findOrFail($id);
        return response()->json($order);
    }

    /**
     * ✅ Checkout: هنا يتم القفل والتنقيص!
     */
    public function store(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $user = $request->user();
            
            // جلب عناصر السلة
            $cartItems = OrderItem::where('user_id', $user->id)
                ->where('status', 'in_cart')
                ->with('product')
                ->lockForUpdate() // ✅ قفل العناصر
                ->get();

            if ($cartItems->isEmpty()) {
                return response()->json(['message' => 'Cart is empty'], 400);
            }

            // ✅ التحقق من المخزون وقفل المنتجات
            $totalPrice = 0;
            foreach ($cartItems as $item) {
                // قفل المنتج للتحديث
                $product = Product::lockForUpdate()->find($item->product_id);
                
                if ($product->avail_quantity < $item->quantity) {
                    throw new \Exception(
                        "Product '{$product->name}' is out of stock. " .
                        "Available: {$product->avail_quantity}, " .
                        "Requested: {$item->quantity}"
                    );
                }

                // ✅ تنقيص المخزون هنا — عند تأكيد الطلب!
                $product->decrement('avail_quantity', $item->quantity);
                
                $totalPrice += $item->quant_price;
            }

            // التحقق من رصيد المحفظة
            if ($user->wallet_balance < $totalPrice) {
                throw new \Exception(
                    'Insufficient wallet balance. ' .
                    "Required: {$totalPrice}, " .
                    "Available: {$user->wallet_balance}"
                );
            }

            // خصم الرصيد
            $user->decrement('wallet_balance', $totalPrice);

            // إنشاء الطلب
            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalPrice,
                'status' => 'completed'
            ]);

            // ربط عناصر السلة بالطلب وتحديث الحالة
            foreach ($cartItems as $item) {
                $item->update([
                    'order_id' => $order->id,
                    'status' => 'ordered'
                ]);
            }

            // تسجيل المعاملة المالية
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'withdraw',
                'amount' => $totalPrice,
                'description' => 'Payment for order #' . $order->id
            ]);

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order->load('items.product'),
                'remaining_balance' => $user->wallet_balance
            ], 201);
        });
    }

    /**
     * إلغاء طلب — إرجاع المخزون والرصيد
     */
    public function cancel(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $order = Order::where('id', $id)
                ->where('user_id', $request->user()->id)
                ->where('status', 'completed')
                ->with('items.product')
                ->firstOrFail();

            // إرجاع المخزون
            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                $product->increment('avail_quantity', $item->quantity);
            }

            // إرجاع الرصيد
            $user = $request->user();
            $user->increment('wallet_balance', $order->total_price);

            // تسجيل استرداد
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'refund',
                'amount' => $order->total_price,
                'description' => 'Refund for cancelled order #' . $order->id
            ]);

            $order->update(['status' => 'cancelled']);

            return response()->json([
                'message' => 'Order cancelled and refunded',
                'refunded_amount' => $order->total_price,
                'current_balance' => $user->wallet_balance
            ]);
        });
    }

    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();
        return response()->json(null, 204);
    }
}