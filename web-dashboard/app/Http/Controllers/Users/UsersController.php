<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UsersController extends Controller
{
    /**
     * User management sepenuhnya dikelola oleh Admin
     * (create, read, update, delete, approve/suspend).
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:Admin');
    }

    public function index(Request $request): View
    {
        $query = User::with('roles')->latest('id');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('account_status', $status);
        }

        return view('users.index', [
            'users' => $query->paginate(10)->withQueryString(),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => Role::pluck('name')->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => 'required|string|max:255|unique:users,username',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
            'account_status' => ['required', Rule::in(['pending', 'active', 'suspended'])],
        ]);

        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 'offline',
            'account_status' => $data['account_status'],
            'approved_at' => $data['account_status'] === 'active' ? now() : null,
            'approved_by' => $data['account_status'] === 'active' ? auth()->id() : null,
        ]);

        $user->syncRoles($data['roles']);

        AdminLog::record('user.create', 'User', $user->id, "Tambah user baru \"{$user->username}\" ({$user->email})");

        return redirect()->route('users.index')
            ->with('success', 'User baru berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        $user->load('roles', 'approvedBy');

        return view('users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => Role::pluck('name')->all(),
            'userRoles' => $user->roles->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
            'account_status' => ['required', Rule::in(['pending', 'active', 'suspended'])],
        ]);

        $user->username = $data['username'];
        $user->name = $data['name'];
        $user->email = $data['email'];

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        // Sinkronkan approved_at/by mengikuti perubahan status.
        if ($data['account_status'] === 'active' && $user->account_status !== 'active') {
            $user->approved_at = now();
            $user->approved_by = auth()->id();
        } elseif ($data['account_status'] !== 'active') {
            $user->approved_at = null;
            $user->approved_by = null;
        }
        $user->account_status = $data['account_status'];

        $user->save();
        $user->syncRoles($data['roles']);

        AdminLog::record('user.update', 'User', $user->id, "Perbarui user \"{$user->username}\" (status: {$user->account_status})");

        return redirect()->route('users.index')
            ->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $user->syncRoles([]);
        $user->delete();

        AdminLog::record('user.delete', 'User', $user->id, "Hapus user \"{$user->username}\" ({$user->email})");

        return redirect()->route('users.index')
            ->with('success', 'User berhasil dihapus.');
    }

    /** Approve / aktifkan akun user. */
    public function approve(User $user): RedirectResponse
    {
        $user->update([
            'account_status' => 'active',
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        AdminLog::record('user.approve', 'User', $user->id, "Setujui/aktifkan akun \"{$user->username}\"");

        return redirect()->back()
            ->with('success', "Akun {$user->name} berhasil diaktifkan.");
    }

    /** Suspend / nonaktifkan akun user. */
    public function suspend(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update([
            'account_status' => 'suspended',
            'approved_at' => null,
            'approved_by' => null,
        ]);

        AdminLog::record('user.suspend', 'User', $user->id, "Suspend/nonaktifkan akun \"{$user->username}\"");

        return redirect()->back()
            ->with('success', "Akun {$user->name} berhasil dinonaktifkan.");
    }
}
