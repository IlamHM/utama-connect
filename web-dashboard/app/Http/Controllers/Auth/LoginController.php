<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Auth\Events\Login;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /** @var string Redirect setelah login. */
    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /** Set status 'online' setelah login. */
    protected function authenticated(Request $request, $user)
    {
        // Blokir login jika akun belum di-approve / disuspend.
        if ($user->account_status !== 'active') {
            $this->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $user->account_status === 'suspended'
                ? 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.'
                : 'Akun Anda belum disetujui oleh admin.';

            return redirect()->route('login')
                ->withErrors(['email' => $message]);
        }

        $user->update(['status' => 'online']);
    }

    /** Logout dan set status 'offline'. */
    public function logout(Request $request)
    {
        $user = $request->user();
        $user->update(['status' => 'offline']);

        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function testUserHasAdminRole()
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->assertTrue($user->hasRole('admin'));
    }
}
