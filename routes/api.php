<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\orderController;
use App\Http\Controllers\orderItemController;
use App\Http\Controllers\productController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
// routes/api.php

//Route::post('/login', [AuthController::class, 'sendOtp']);
Route::post('/email/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/email/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('/email/login', [AuthController::class, 'login'])->middleware('throttle:5,1');;
Route::post('/email/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/email/requestPasswordReset', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:3,1');
Route::post('/email/resetPasswordWithOtp', [AuthController::class, 'resetPasswordWithOtp']);
Route::post('/email/resendOtp', [AuthController::class, 'resendOtp'])->middleware('throttle:3,1');

Route::get('showProducts', [productController::class, 'showProducts'])->middleware('auth:sanctum');
Route::get('showProduct/{id}', [productController::class, 'showProduct'])->middleware('auth:sanctum');
Route::post('addProduct', [productController::class, 'addProduct'])->middleware('auth:sanctum');
Route::put('updateProduct/{id}', [productController::class, 'updateProduct'])->middleware('auth:sanctum');
Route::delete('deleteProduct/{id}', [productController::class, 'deleteProduct'])->middleware('auth:sanctum');
Route::post('addtoCart', [orderItemController::class, 'addtoCart'])->middleware('auth:sanctum');
Route::delete('removeFromCart/{id}', [orderItemController::class, 'removeFromCart'])->middleware('auth:sanctum');
Route::get('showCart', [orderItemController::class, 'showCart'])->middleware('auth:sanctum');
Route::get('showOrders', [orderController::class, 'index'])->middleware('auth:sanctum');
Route::get('showOrder/{id}', [orderController::class, 'show'])->middleware('auth:sanctum');
Route::post('addOrder', [orderController::class, 'store'])->middleware('auth:sanctum');
Route::delete('deleteOrder/{id}', [orderController::class, 'destroy'])->middleware('auth:sanctum');