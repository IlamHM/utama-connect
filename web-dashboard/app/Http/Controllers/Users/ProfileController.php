<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'name'            => 'required|string|max:255',
            'username'        => 'required|string|max:255|unique:users,username,' . $user->id,
            'email'           => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'profile_picture' => 'nullable|string',
            'bio'             => 'nullable|string',
            'major'           => 'nullable|string|max:255',
        ]);

        // Transaksi agar kedua tabel konsisten.
        DB::transaction(function () use ($request, $user) {

            $user->update([
                'name'     => $request->name,
                'username' => $request->username,
                'email'    => $request->email,
            ]);

            // Update or create user_profiles milik user ini.
            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'profile_picture' => $request->profile_picture,
                    'bio'             => $request->bio,
                    'major'           => $request->major,
                ]
            );
        });

        return redirect()->route('users.index')->with('success', 'Profile updated successfully.');
    }
}