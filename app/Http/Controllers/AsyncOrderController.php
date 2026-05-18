<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateInvoiceJob;
use App\Jobs\ProcessOrderJob;
use App\Jobs\SendEmailJob;
use App\Models\Order;
use Illuminate\Http\Request;

class AsyncOrderController extends Controller
{
    /**
     * ✅ Checkout غير متزامن — يدير الموارد بذكاء
     */
    public function asyncCheckout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = \App\Models\Product::find($request->product_id);

        $order = Order::create([
            'user_id' => $request->user()->id,
            'total_price' => $product->price * $request->quantity,
            'status' => 'pending',
        ]);

        // ✅ إرسال للـ Queue — لا يستهلك موارد الـ Request!
        ProcessOrderJob::dispatch($order->id)->onQueue('orders');
        SendEmailJob::dispatch($order->id, 'confirmation')->onQueue('emails');
        GenerateInvoiceJob::dispatch($order->id)->onQueue('invoices');

        return response()->json([
            'success' => true,
            'message' => 'Order queued for processing',
            'order_id' => $order->id,
            'status' => 'pending'
        ]);
    }

    /**
     * ❌ Checkout متزامن — يستهلك كل الموارد
     */
    public function syncCheckout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = \App\Models\Product::find($request->product_id);

        // ❌ كل شيء في نفس الـ Request — بطيء ومستهلك!
        sleep(2); // محاكاة معالجة
        sleep(2); // محاكاة بريد
        sleep(3); // محاكاة فاتورة

        $order = Order::create([
            'user_id' => $request->user()->id,
            'total_price' => $product->price * $request->quantity,
            'status' => 'completed'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ordered (SYNC — slow & heavy!)',
            'order_id' => $order->id
        ]);
    }
}