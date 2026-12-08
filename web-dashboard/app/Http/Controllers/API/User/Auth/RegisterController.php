<?php

namespace App\Http\Controllers\API\User\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Folder;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    /** Registrasi user baru. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $isMahasiswa = (bool) preg_match('/@(?:widit|widyatama)(?:\.[a-z0-9-]+)*$/i', $validated['email']);
        $role = $isMahasiswa ? 'Mahasiswa' : 'User';

        $user = DB::transaction(function () use ($validated, $role) {
            $user = User::create([
                'username' => $validated['username'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'status' => 'offline',
                'account_status' => 'pending',
            ]);

            $defaultPath = '/' . strtolower(str_replace(' ', '_', $validated['username']));

            Folder::create([
                'user_id' => $user->id,
                'dir' => $defaultPath,
                'status' => $role,
            ]);

            UserProfile::create(['user_id' => $user->id]);
            $user->assignRole($role);

            return $user;
        });

        return response()->json([
            'message' => 'Registration successful. Please wait for admin approval before logging in.',
        ], 201);
    }
}