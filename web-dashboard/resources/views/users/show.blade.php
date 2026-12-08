@extends('layouts.app')

@section('title', 'User Detail')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="fw-bold fs-3 text-dark">User Detail</h1>
  <div class="d-flex gap-2">
    <a href="{{ route('users.edit', $user->id) }}" class="btn btn-warning text-white">Edit</a>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Kembali</a>
  </div>
</div>

<div class="card-modern p-4" style="max-width: 720px;">
  @php
    $badge = ['pending' => 'bg-warning text-dark', 'active' => 'bg-success', 'suspended' => 'bg-danger'][$user->account_status] ?? 'bg-secondary';
  @endphp
  <table class="table align-middle mb-0">
    <tbody>
      <tr><th style="width: 220px;">Name</th><td>{{ $user->name }}</td></tr>
      <tr><th>Username</th><td>{{ $user->username }}</td></tr>
      <tr><th>Email</th><td>{{ $user->email }}</td></tr>
      <tr>
        <th>Role</th>
        <td>
          @forelse ($user->roles as $role)
            <span class="badge bg-secondary">{{ $role->name }}</span>
          @empty
            <span class="text-muted">-</span>
          @endforelse
        </td>
      </tr>
      <tr><th>Account Status</th><td><span class="badge {{ $badge }}">{{ ucfirst($user->account_status) }}</span></td></tr>
      <tr><th>Presence</th><td>{{ ucfirst($user->status) }}</td></tr>
      <tr><th>Approved At</th><td>{{ $user->approved_at ? $user->approved_at->format('d M Y H:i') : '-' }}</td></tr>
      <tr><th>Approved By</th><td>{{ optional($user->approvedBy)->name ?? '-' }}</td></tr>
      <tr><th>Registered</th><td>{{ $user->created_at ? $user->created_at->format('d M Y H:i') : '-' }}</td></tr>
    </tbody>
  </table>
</div>
@endsection
