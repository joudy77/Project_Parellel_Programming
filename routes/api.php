<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\orderController;
use App\Http\Controllers\orderItemController;
use App\Http\Controllers\productController;
use App\Http\Controllers\TransactionsController;
use App\Http\Controllers\RaceConditionTestController;
use App\Http\Controllers\AsyncOrderController;
use App\Http\Controllers\LoadTestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ========== Auth ==========
Route::post('/email/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('/email/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/email/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/email/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/email/requestPasswordReset', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:3,1');
Route::post('/email/resetPasswordWithOtp', [AuthController::class, 'resetPasswordWithOtp']);
Route::post('/email/resendOtp', [AuthController::class, 'resendOtp'])->middleware('throttle:3,1');

// ========== Products ==========
Route::get('showProducts', [productController::class, 'showProducts'])->middleware('auth:sanctum');
Route::get('showProduct/{id}', [productController::class, 'showProduct'])->middleware('auth:sanctum');
Route::post('addProduct', [productController::class, 'addProduct'])->middleware('auth:sanctum');
Route::put('updateProduct/{id}', [productController::class, 'updateProduct'])->middleware('auth:sanctum');
Route::delete('deleteProduct/{id}', [productController::class, 'deleteProduct'])->middleware('auth:sanctum');

// ========== Cart (لا تأثير على المخزون) ==========
Route::post('addtoCart', [orderItemController::class, 'addtoCart'])->middleware('auth:sanctum');
Route::put('updateCartItem/{id}', [orderItemController::class, 'updateCartItem'])->middleware('auth:sanctum');
Route::delete('removeFromCart/{id}', [orderItemController::class, 'removeFromCart'])->middleware('auth:sanctum');
Route::get('showCart', [orderItemController::class, 'showCart'])->middleware('auth:sanctum');
Route::delete('clearCart', [orderItemController::class, 'clearCart'])->middleware('auth:sanctum');

// ========== Orders (هنا يتم القفل والتنقيص!) ==========
Route::get('showOrders', [orderController::class, 'index'])->middleware('auth:sanctum');
Route::get('showOrder/{id}', [orderController::class, 'show'])->middleware('auth:sanctum');
Route::post('checkout', [orderController::class, 'store'])->middleware('auth:sanctum');
Route::post('cancelOrder/{id}', [orderController::class, 'cancel'])->middleware('auth:sanctum');
Route::delete('deleteOrder/{id}', [orderController::class, 'destroy'])->middleware('auth:sanctum');

// ========== Wallet ==========
Route::post('deposit', [TransactionsController::class, 'deposit'])->middleware('auth:sanctum');
Route::post('payOrder', [TransactionsController::class, 'payOrder'])->middleware('auth:sanctum');
Route::post('refund', [TransactionsController::class, 'refund'])->middleware('auth:sanctum');
Route::get('transactions', [TransactionsController::class, 'history'])->middleware('auth:sanctum');

// ========== Tests (للاختبار فقط) ==========
Route::post('/test/checkout-no-lock', [RaceConditionTestController::class, 'checkoutNoLock'])->middleware('auth:sanctum');
Route::post('/test/checkout-with-lock', [RaceConditionTestController::class, 'checkoutWithLock']);//->middleware('auth:sanctum');
Route::post('/async/sync-checkout', [AsyncOrderController::class, 'syncCheckout']);//->middleware('auth:sanctum');
Route::post('/async/async-checkout', [AsyncOrderController::class, 'asyncCheckout'])->middleware('auth:sanctum');
Route::get('/health', [LoadTestController::class, 'healthCheck']);
Route::get('/heavy', [LoadTestController::class, 'heavyOperation']);