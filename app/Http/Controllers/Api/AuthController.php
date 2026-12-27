<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = Auth::user();
        if ($user->estDesactive()) {
            return response()->json(['message' => __('auth.compte_desactive')], 403);
        }
        if (!$user->hasRole('agent')) {
            return response()->json(['message' => 'Unauthorized. User does not have the correct role.'], 403);
        }
        if (!$user->hasVerifiedEmail()) {
            return response()->json(['message' => __('auth.email_non_confirme')], 403);
        }
        return response()->json(['token' => $user->createToken('API Token')->plainTextToken], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Logged out'], 200);
    }
}
