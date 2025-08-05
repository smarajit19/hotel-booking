<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\App;


class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 3,
            'is_approved' => 1,
        ]);

        return response()->json(['message' => 'User registered successfully']);
    }

    public function vendor_admin_store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'role' => 'required|in:1,2', // Only Admin or Vendor allowed
            'password' => 'required|confirmed|min:8',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $request->role,
            'is_approved' => 0,
            'password' => Hash::make($request->password),
        ]);

        return response()->json(['message' => 'User created successfully', 'user' => $user], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        $user = Auth::user();

        // Additional check: For roles 1 and 2, is_approved must be 1
        if (in_array($user->role, [1, 2]) && $user->is_approved != 1) {
            Auth::logout(); // optional: clear the session
            throw ValidationException::withMessages([
                'email' => ['Your account is not approved yet.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }


    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }


    public function checkEmail(Request $req)
    {
        $req->validate(['email' => 'required|email']);

        // Always make / refresh a 6‑digit numeric OTP
        $otp = rand(100000, 999999);

        /* ------------------------------------------------
       1) Registered real user -> ask to log in
       ------------------------------------------------ */
        $user = User::where('email', $req->email)->first();
        if ($user && !$user->is_guest) {
            return response()->json([
                'exists'  => true,
                'message' => 'User exists – please log in.'
            ]);
        }

        /* ------------------------------------------------
       2) Guest user already exists  -> update OTP
       ------------------------------------------------ */
        if ($user && $user->is_guest) {
            $user->otp_token = $otp;
            $user->save();

            Log::info("📩 OTP for {$user->email} is {$otp}");

            return response()->json([
                'exists'      => false,
                'guest_token' => $otp,            // plain OTP token for demo
                'message'     => 'Guest user – verify OTP.',
                'testing_otp' => App::isProduction() ? null : $otp
            ]);
        }

        /* ------------------------------------------------
       3) New guest user  -> create + store OTP
       ------------------------------------------------ */
        $guest = User::create([
            'email'     => $req->email,
            'name'      => 'Guest‑' . Str::random(6),
            'password'  => bcrypt(Str::random(12)),  // dummy pass
            'is_guest'  => 1,
            'otp_token' => $otp,
            'role' => 3,
        ]);

        Log::info("📩 OTP for {$guest->email} is {$otp}");

        return response()->json([
            'exists'      => false,
            'guest_token' => $otp,
            'message'     => 'Guest created – verify OTP.',
            'testing_otp' => App::isProduction() ? null : $otp
        ], 201);
    }


    /* -------------------------------------------------
       POST /verify-otp
       ------------------------------------------------- */
    public function verifyOtp(Request $req)
    {
        $req->validate([
            'email'     => 'required|email',
            'otp_token' => 'required|string'
        ]);

        $user = User::where('email', $req->email)
            ->where('otp_token', $req->otp_token)
            ->where('is_guest', 1)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid OTP.'], 401);
        }


        // Generate Sanctum token for guest user
        $token = $user->createToken('guest-token')->plainTextToken;

        return response()->json([
            'message' => 'OTP verified. Guest logged in.',
            'user' => $user,
            'token' => $token
        ]);
    }
}
