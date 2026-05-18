<?php

namespace App\Http\Controllers;

use App\Models\Notification as NotificationModel;
use App\Models\Order;
use App\Models\Treatment;
use Illuminate\Container\Attributes\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB as FacadesDB;

class TransactionsController extends Controller
{
    //
    public function deposit(Request $request)
{
    $request->validate([
        'amount' => 'required|numeric|min:1',
    ]);

    $user = $request->user();
    $user->wallet_balance += $request->amount;
    $user->save();

    $user->transactions()->create([
        'type' => 'deposit',
        'amount' => $request->amount,
        'description' => 'Wallet recharge',
    ]);

    return response()->json(['message' => 'Deposit successful', 'balance' => $user->wallet_balance]);
}

/*
public function pay(Request $request)
{
    $request->validate([
        'treatment_id' => 'required|exists:treatments,id',
    ]);

    $user = $request->user();
    $patient=$user->patient;
    $treatment_id=$request->treatment_id;
    $treatment=Treatment::find($treatment_id);
    if ($treatment->paid) {
    return response()->json(['message' => 'This treatment is already paid'], 400);
}



/* if ($user->wallet_balance < $treatment->bill) {
        return response()->json(['message' => 'Insufficient balance'], 400);
    }
        if ((float)$patient->wallet_balance < (float)$treatment->bill) {
    return response()->json(['message' => 'Insufficient balance'], 400);
}

DB::transaction(function () use ($patient, $user, $treatment) {
    $patient->wallet_balance -= $treatment->bill;
    $patient->save();

    $user->transactions()->create([
        'type' => 'withdraw',
        'amount' => $treatment->bill,
        'description' => 'Payment for order',
    ]);
    $treatment->paid=true;
    $treatment->save();
    Notification:: create([
        'user_id'=>$user->id,
        'is_read'=>false,
        'title'=>'paid',
        'content'=>"paid from your account $treatment->bill for a treatment"
    ]);

    return response()->json(['message' => 'Payment successful', 'balance' => $patient->wallet_balance]);
}
)}*/
public function pay(Request $request)
{
    $request->validate([
        'treatment_id' => 'required|exists:treatments,id',
    ]);

    $user     = $request->user();
    $patient  = $user->patient;
    $order = Order::findOrFail($request->treatment_id);

    // تحقق من الرصيد
    if ((float)$patient->wallet_balance < (float)$order->total_price) {
        return response()->json(['message' => 'Insufficient balance'], 400);
    }

    // منع الدفع المكرر
    if ($order->paid) {
        return response()->json(['message' => 'This order is already paid'], 400);
    }

    FacadesDB::transaction(function () use ($patient, $user, $order) {
        $patient->wallet_balance -= $order->total_price;
        $patient->save();

        $user->transactions()->create([
            'type' => 'withdraw',
            'amount' => $order->total_price,
            'description' => 'Payment for order',
        ]);

        $order->paid = true;
        $order->save();

        $notification=NotificationModel::create([
            'user_id'=>$user->id,
            'title'=>'paid',
            'content'=>"Paid from your account $order->total_price for an order",
            'is_read'=>false,
            
            
        ]);
    });

    return response()->json([
        'message' => 'Payment successful',
        'balance' => $patient->wallet_balance
    ]);
}

}