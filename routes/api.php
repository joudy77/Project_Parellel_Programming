<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\orderController;
use App\Http\Controllers\orderItemController;
use App\Http\Controllers\productController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ============================================================
// Auth Routes
// ============================================================
Route::post('/email/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/email/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('/email/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/email/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/email/requestPasswordReset', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:3,1');
Route::post('/email/resetPasswordWithOtp', [AuthController::class, 'resetPasswordWithOtp']);
Route::post('/email/resendOtp', [AuthController::class, 'resendOtp'])->middleware('throttle:3,1');

// ============================================================
// Products - المتطلب 6 (Cache في كل endpoint)
// ============================================================
Route::middleware('auth:sanctum')->group(function () {
    Route::get('showProducts', [productController::class, 'showProducts']);
    Route::get('showProduct/{id}', [productController::class, 'showProduct']);
    Route::post('addProduct', [productController::class, 'addProduct']);
    Route::put('updateProduct/{id}', [productController::class, 'updateProduct']);
    Route::delete('deleteProduct/{id}', [productController::class, 'deleteProduct']);
    Route::get('topProducts', [productController::class, 'topProducts']);
    Route::get('cacheStatus', [productController::class, 'cacheStatus']);
    Route::post('clearProductCache', [productController::class, 'clearCache']);
});

// ============================================================
// Cart - المتطلب 6 (CartCacheService)
// ============================================================
Route::middleware('auth:sanctum')->group(function () {
    Route::post('addtoCart', [orderItemController::class, 'addtoCart']);
    Route::delete('removeFromCart/{id}', [orderItemController::class, 'removeFromCart']);
    Route::get('showCart', [orderItemController::class, 'showCart']);
});

// ============================================================
// Orders - المتطلب 6 + 7 + 8
// ?lock=optimistic (افتراضي) أو ?lock=pessimistic
// ============================================================
Route::middleware('auth:sanctum')->group(function () {
    Route::get('showOrders', [orderController::class, 'index']);
    Route::get('showOrder/{id}', [orderController::class, 'show']);
    Route::get('myOrders', [orderController::class, 'userOrders']);
    Route::post('addOrder', [orderController::class, 'store']);
    Route::delete('deleteOrder/{id}', [orderController::class, 'destroy']);
});