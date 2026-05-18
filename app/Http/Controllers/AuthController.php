<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Mail\SendOtpMail;
use App\Models\User;
use App\Notifications\VerifyEmailWithOTP;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $otp = random_int(0000, 9999);

        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'name' => $request->name,
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $user->notify(new VerifyEmailWithOTP($otp));

        return response()->json([
            'message' => __('messages.otp_sent')
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:4'
        ]);

        $user = User::where('email', $request->email)->first();

        if (
            !$user ||
            $user->otp_code !== $request->otp ||
            now()->gt($user->otp_expires_at)
        ) {
            return response()->json([
                'message' => __('messages.invalid_otp')
            ], 422);
        }

        $token = $user->createToken('myToken')->plainTextToken;
        $user->email_verified_at = now();
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->save();

        return response()->json([
            'message' => __('messages.email_verified'),
            'token' => $token,
            'user' => $user,
        ],200);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|max:50',
            'password' => 'required|string|max:15|min:8',
        ]);

        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => __('messages.invalid_credentials')
            ], 401);
        }

        $user = User::where('email', $request->email)->firstOrFail();

        if (!$user->email_verified_at) {
            return response()->json([
                'message' => __('messages.email_not_verified')
            ], 403);
        }

        $token = $user->createToken('myToken')->plainTextToken;

        return response()->json([
            'message' => __('messages.login_success'),
            'token' => $token,
        ],200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => __('messages.logout_success', [], app()->getLocale()) ?? 'تم تسجيل الخروج بنجاح'
        ], 200);
    }

    public function resendOtp(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => __('messages.user_not_found')
            ], 404);
        }

        if ($user->email_verified_at) {
            return response()->json([
                'message' => __('messages.email_already_verified')
            ], 400);
        }

        $otp = random_int(0000, 9999);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $user->notify(new VerifyEmailWithOTP($otp));

        return response()->json([
            'message' => __('messages.otp_sent')
        ],200);
    }

    public function requestPasswordReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => __('messages.user_not_found')
            ], 404);
        }

        $otp = random_int(1000, 9999);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $user->notify(new VerifyEmailWithOTP($otp));

        return response()->json([
            'message' => __('messages.otp_sent')
        ]);
    }

    public function resetPasswordWithOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:4',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => __('messages.user_not_found')
            ], 404);
        }

        if (
            $user->otp_code !== $request->otp ||
            now()->gt($user->otp_expires_at)
        ) {
            return response()->json([
                'message' => __('messages.invalid_otp')
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        return response()->json([
            'message' => __('messages.password_reset_success')
        ],200);
    }
}
