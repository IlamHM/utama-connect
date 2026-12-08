<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Roles;
use App\Models\Folder;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    use RegistersUsers;

    /** @var string Redirect setelah registrasi. */
    protected $redirectTo = '/';

    public function __construct()
    {
        $this->middleware('guest');
    }

    /** Validator untuk request registrasi. */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    /** Buat user baru setelah registrasi valid. */
    protected function create(array $data)
    {
        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 'offline',
            // Akun baru menunggu persetujuan admin sebelum bisa login.
            'account_status' => 'pending',
        ]);

        // Default path berdasarkan username.
        $username = strtolower(str_replace(' ', '_', $data['username']));
        $defaultPath = '/'. $username;

        $rolename = Roles::where('id', $data['roles_id'])->value('name');
        Folder::create([
            'user_id' => $user->id,
            'dir' => $defaultPath,
            'status' => $rolename,
        ]);

        $user->assignRole($rolename);

        return $user;
    }
    
    public function showRegistrationForm(){
        $roles = Roles::all();
        return view('auth.register', compact('roles'));
    }
}
