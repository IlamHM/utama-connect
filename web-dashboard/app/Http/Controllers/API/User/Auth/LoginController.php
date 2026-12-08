<?php

namespace App\Http\Controllers\API\User\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginValue = $request->input('login');
        $password = $request->input('password');

        $user = User::where('email', $loginValue)
            ->orWhere('username', $loginValue)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (!$user->isActive()) {
            $message = $user->account_status === 'suspended'
                ? 'Your account has been suspended. Please contact an administrator.'
                : 'Your account is waiting for admin approval.';

            return response()->json(['message' => $message], 403);
        }

        Auth::login($user);
        $user->update(['status' => 'online']);

        $token = $user->createToken('API_Token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'message' => 'Login successful',
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $user->update(['status' => 'offline']);

            $user->currentAccessToken()->delete();
        }

        return response()->json(['message' => 'Successfully logged out',
        'user' => $user]);
    }
}
