<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderItemRequest;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;

class orderItemController extends Controller
{
    //
    public function addtoCart(OrderItemRequest $request)
    {
        $quantity = $request->input('quantity');
        $product = $request->input('product_id');
        $product = Product::findorFail($product);
        if ($product->avail_quantity < $quantity) {
            return response()->json(['message' => 'Not enough quantity available'], 400);
        }
        $order_item = OrderItem::create($request->all());
        $product->avail_quantity -= $quantity;
        $product->save();
        // $user = $request->user();
        // $cart = $user->cart ?? [];
        // if(!in_array($order_item->id, array_column($cart, 'order_item_id'))) {
        //     $cart[] = [
        //         'order_item_id' => $order_item->id,
        //     ];
        // }
        // else{
        //     $order_item->quantity += $quantity;
        //     $order_item->save();
        //     $product->avail_quantity -= $quantity;
        //     $product->save();
        // }
        // $user->cart = $cart;
        // $user->save();
        $user_order_items= OrderItem::where('user_id', $request->user()->id)
    ->where('status', 'in_cart')
    ->get();
        foreach ($user_order_items as $item) {
            if($item->product_id == $order_item->product_id && $item->id != $order_item->id) {
                $item->quantity += $order_item->quantity;
                $item->save();
                $product->avail_quantity -= $order_item->quantity;
                $product->save();
                $order_item->delete();
                break;
            }
        }
        return response()->json(['message' => 'Product added to cart'], 200);
    }
    public function removeFromCart(Request $request, $id)
    {
        $user = $request->user();
        // $cart = $user->cart ?? [];
        // $cart = array_filter($cart, function ($item) use ($id) {
        //     return $item['order_item_id'] != $id;
        // });
            $order_item = OrderItem::findorFail($id);
            $product = $order_item->product;
            $product->avail_quantity += $order_item->quantity;
            $product->save();
            $order_item->delete();
        //$user->cart = $cart;
        $order_item = OrderItem::findorFail($id);
        $order_item->delete();
        $user->save();
        return response()->json(['message' => 'Product removed from cart'], 200);
    }

    public function showCart(Request $request)
    {
        $user = $request->user();
        // $cart = $user->cart ?? [];
        // $cartItems = OrderItem::whereIn('id', array_column($cart, 'order_item_id'))->get();
        OrderItem::where('user_id', $user->id)
    ->where('status', 'in_cart')
    ->get();
        return response()->json( 200);
    }
    public function clearCart(Request $request)
    {
        $user = $request->user();
        //     $cart = $user->cart ?? [];
        // foreach ($cart as $item) {
        //     $order_item = OrderItem::findOrFail($item['order_item_id']);
        //     $product = $order_item->product;
        //     $product->avail_quantity += $order_item->quantity;
        //     $product->save();
        //     $order_item->delete();
        // }
        OrderItem::where('user_id', $user->id)
    ->where('status', 'in_cart')
    ->get()
    ->each(function ($order_item) {
        $product = $order_item->product;
        $product->avail_quantity += $order_item->quantity;
        $product->save();
        $order_item->delete();
    });
        $cart = [];
        $user->cart = $cart;
        $user->save();
        return response()->json(['message' => 'Cart cleared'], 200);
    }
    public function index()
    {
        //
        $order_items = OrderItem::all();
        return response()->json($order_items);
    }
    public function update(OrderItemRequest $request, $id)
    {
        //
        $order_item = OrderItem::findOrFail($id);
        $order_item->update($request->all());
        foreach ($order_item->product as $product) {
            $product->avail_quantity -= $order_item->quantity;
            $product->save();
        }
        if (!$order_item) {
            return response()->json(['message' => 'Order item not found'], 404);
        }
        return response()->json($order_item, 200);
    }
}
