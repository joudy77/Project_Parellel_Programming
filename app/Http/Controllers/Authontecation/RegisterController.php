<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Notifications\VerifyEmailWithOTP;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;


use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    //
    public function register(RegisterRequest $request)
{
    $user = User::create([
        'email' => $request->email,
        'password' => Hash::make($request->password),
    ]);

    $otp = random_int(1000, 9999);
    $user->forceFill(['otp_code' => $otp, 'otp_expires_at' => now()->addMinutes(10)])->save();

    $user->notify(new VerifyEmailWithOTP($otp));

    return response()->json(['message' => __('تم إرسال رمز التحقق إلى بريدك.')]);
}
public function verifyOtp(Request $request)
{
    $request->validate(['email' => 'required|email', 'otp' => 'required|digits:4']);

    $user = User::where('email', $request->email)->first();

    if (!$user || $user->otp_code !== $request->otp || now()->gt($user->otp_expires_at)) {
        return response()->json(['message' => __('رمز التحقق غير صالح أو منتهي')], 422);
    }

    $user->email_verified_at = now();
    $user->otp_code = null;
    $user->otp_expires_at = null;
    $user->save();

    return response()->json(['message' => __('تم تفعيل بريدك الإلكتروني بنجاح')]);
}
/*public function login(Request $request)
{
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required|string',
    ]);

    if (!Auth::attempt($credentials)) {
        return response()->json(['message' => __('messages.invalid_credentials')], 401);
    }

    $user = Auth::user();

    if (!$user->email_verified_at) {
        Auth::logout();
        return response()->json(['message' => __('messages.email_not_verified')], 403);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'message' => __('messages.login_success'),
        'token' => $token,
        'user' => $user,
    ]);
}*/

 public function login(Request $request) {
        $request->validate([
            'email' => 'required|string|max:10',
            'password' => 'required|string|max:15|min:8',
        ]);
    
        $credentials = $request->only('email', 'password');
    
        if (!Auth::attempt($credentials))  {
            return response()->json(['message' => 'invalid email or password'], 401);
        }
    
        $user = User::where('email', $request->email)->firstOrFail();
        $token = $user->createToken('myToken')->plainTextToken;
    if (!$user->email_verified_at) {
    return response()->json(['message' => __('يجب تفعيل البريد الإلكتروني أولاً')], 403);
}

        return response()->json(['message' => 'login Successful', 'token' => $token], 200);
    }
public function logout(Request $request){
$request->user()->currentAccessToken()->delete();
return response()->json(['message =>logout Successful'],200);
    }


}
