<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionsController extends Controller
{
    /**
     * إيداع رصيد في المحفظة
     */
    public function deposit(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1|max:10000',
        ]);

        return DB::transaction(function () use ($request) {
            $user = $request->user();
            $user->increment('wallet_balance', $request->amount);

            $transaction = $user->transactions()->create([
                'type' => 'deposit',
                'amount' => $request->amount,
                'description' => 'Wallet recharge',
            ]);

            return response()->json([
                'message' => 'Deposit successful',
                'balance' => $user->wallet_balance,
                'transaction' => $transaction
            ]);
        });
    }

    /**
     * سحب/دفع من المحفظة (للطلبات)
     */
    public function payOrder(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        return DB::transaction(function () use ($request) {
            $user = $request->user();
            $order = Order::where('user_id', $user->id)
                ->where('status', 'pending')
                ->findOrFail($request->order_id);

            if ($user->wallet_balance < $order->total_price) {
                return response()->json([
                    'message' => 'Insufficient balance'
                ], 400);
            }

            $user->decrement('wallet_balance', $order->total_price);
            $order->update(['status' => 'paid']);

            $transaction = $user->transactions()->create([
                'type' => 'withdraw',
                'amount' => $order->total_price,
                'description' => 'Payment for order #' . $order->id,
            ]);

            // إشعار
            Notification::create([
                'user_id' => $user->id,
                'title' => 'Payment Successful',
                'content' => "Paid {$order->total_price} for order #{$order->id}",
                'is_read' => false,
            ]);

            return response()->json([
                'message' => 'Payment successful',
                'balance' => $user->wallet_balance,
                'order' => $order
            ]);
        });
    }

    /**
     * استرداد المبلغ (Refund)
     */
    public function refund(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        return DB::transaction(function () use ($request) {
            $user = $request->user();
            $order = Order::where('user_id', $user->id)
                ->where('status', 'paid')
                ->findOrFail($request->order_id);

            $user->increment('wallet_balance', $order->total_price);
            $order->update(['status' => 'refunded']);

            $transaction = $user->transactions()->create([
                'type' => 'refund',
                'amount' => $order->total_price,
                'description' => 'Refund for order #' . $order->id,
            ]);

            // إرجاع المخزون
            foreach ($order->items as $item) {
                $item->product->increment('avail_quantity', $item->quantity);
            }

            return response()->json([
                'message' => 'Refund successful',
                'balance' => $user->wallet_balance
            ]);
        });
    }

    /**
     * سجل المعاملات
     */
    public function history(Request $request)
    {
        $transactions = $request->user()
            ->transactions()
            ->latest()
            ->paginate(20);

        return response()->json($transactions);
    }
}