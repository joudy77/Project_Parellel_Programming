<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Order;
use Illuminate\Http\Request;

class orderController extends Controller
{
    //
    public function index()
    {
        //
        $orders = Order::all();
        return response()->json($orders);
    }
    public function show($id)
    {
        //
        $order = Order::findOrFail($id);
        
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }
        return response()->json($order);
    }
    public function store(OrderRequest $request)
    {
        //
        if (!$request->user()->cart || count($request->user()->cart) == 0) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }
        
        $order = Order::create($request->all());
        $user = $request->user();
        $user->orders()->save($order);
        $user->cart->clear();
        foreach ($order->items as $item) {
            $product = $item->product;
            $product->avail_quantity -= $item->quantity;
            $product->save();
        }
        return response()->json($order, 201);
    }
    
    public function destroy($id)
    {
        //
        $order = Order::findOrFail($id);
        $order->delete();
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }
        return response()->json(null, 204);
    }
    
}