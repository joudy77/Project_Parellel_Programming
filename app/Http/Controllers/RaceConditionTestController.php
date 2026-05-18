<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RaceConditionTestController extends Controller
{
    /**
     * ❌ بدون حماية — للاختبار فقط
     */
    public function checkoutNoLock(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        // ⚠️ بدون transaction وبدون lock!
        $product = Product::find($request->product_id);

        if ($product->avail_quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Out of stock',
                'remaining_stock' => $product->avail_quantity
            ], 400);
        }

        // تحديث بدون قفل — Race Condition هنا!
        $product->avail_quantity -= $request->quantity;
        $product->save();

        // تسجيل للمراقبة
        Log::info('NO LOCK: Stock reduced', [
            'product_id' => $product->id,
            'remaining' => $product->avail_quantity
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ordered (NO LOCK!)',
            'remaining_stock' => $product->avail_quantity
        ]);
    }

    /**
     * ✅ مع Pessimistic Lock
     */
    public function checkoutWithLock(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        try {
            $result = DB::transaction(function () use ($request) {
                // ✅ قفل المنتج
                $product = Product::lockForUpdate()
                    ->findOrFail($request->product_id);

                if ($product->avail_quantity < $request->quantity) {
                    throw new \Exception('Out of stock');
                }

                $product->decrement('avail_quantity', $request->quantity);

                Log::info('WITH LOCK: Stock reduced', [
                    'product_id' => $product->id,
                    'remaining' => $product->fresh()->avail_quantity
                ]);

                return [
                    'remaining_stock' => $product->fresh()->avail_quantity
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Ordered (WITH LOCK)',
                'remaining_stock' => $result['remaining_stock']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}