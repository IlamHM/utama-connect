@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="fw-bold fs-3 text-dark">User Management</h1>
  <a href="{{ route('users.create') }}" class="btn btn-primary d-flex align-items-center">
    <span class="material-icons me-2">person_add</span> Add New User
  </a>
</div>

@if (session('success'))
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif
@if (session('error'))
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif

<div class="card-modern p-3 mb-3">
  <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-center">
    <div class="col-md-6">
      <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control"
             placeholder="Cari nama, username, atau email...">
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <option value="pending"   {{ ($statusFilter ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
        <option value="active"    {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>Active</option>
        <option value="suspended" {{ ($statusFilter ?? '') === 'suspended' ? 'selected' : '' }}>Suspended</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-outline-primary flex-grow-1">Filter</button>
      <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="card-modern p-0">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>Name</th>
          <th>Username</th>
          <th>Email</th>
          <th>Role</th>
          <th>Status</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($users as $user)
        <tr>
          <td>{{ $loop->iteration + ($users->currentPage() - 1) * $users->perPage() }}</td>
          <td>{{ $user->name }}</td>
          <td>{{ $user->username }}</td>
          <td>{{ $user->email }}</td>
          <td>
            @forelse ($user->roles as $role)
              <span class="badge bg-secondary">{{ $role->name }}</span>
            @empty
              <span class="text-muted">-</span>
            @endforelse
          </td>
          <td>
            @php
              $badge = ['pending' => 'bg-warning text-dark', 'active' => 'bg-success', 'suspended' => 'bg-danger'][$user->account_status] ?? 'bg-secondary';
            @endphp
            <span class="badge {{ $badge }}">{{ ucfirst($user->account_status) }}</span>
          </td>
          <td class="text-center text-nowrap">
            <a href="{{ route('users.show', $user->id) }}" class="btn btn-sm btn-outline-primary me-1">View</a>
            <a href="{{ route('users.edit', $user->id) }}" class="btn btn-sm btn-warning text-white me-1">Edit</a>

            @if ($user->account_status !== 'active')
              <form action="{{ route('users.approve', $user->id) }}" method="POST" class="d-inline">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm btn-success me-1">Approve</button>
              </form>
            @else
              <form action="{{ route('users.suspend', $user->id) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Nonaktifkan akun {{ $user->name }}?');">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm btn-secondary me-1"
                        {{ $user->id === auth()->id() ? 'disabled' : '' }}>Suspend</button>
              </form>
            @endif

            <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline"
                  onsubmit="return confirm('Hapus akun {{ $user->name }}? Tindakan ini tidak bisa dibatalkan.');">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-sm btn-danger"
                      {{ $user->id === auth()->id() ? 'disabled' : '' }}>Delete</button>
            </form>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="7" class="text-center text-muted py-4">Tidak ada data user.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
    <div class="d-flex justify-content-center mt-4 pb-3">
      {{ $users->links('pagination::bootstrap-5') }}
    </div>
  </div>
</div>
@endsection
