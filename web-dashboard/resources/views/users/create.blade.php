@extends('layouts.app')

@section('title', 'Add New User')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="fw-bold fs-3 text-dark">Add New User</h1>
  <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card-modern p-4" style="max-width: 720px;">
  <form action="{{ route('users.store') }}" method="POST">
    @csrf

    <div class="mb-3">
      <label class="form-label fw-semibold">Name</label>
      <input type="text" name="name" value="{{ old('name') }}"
             class="form-control @error('name') is-invalid @enderror" required>
      @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Username</label>
      <input type="text" name="username" value="{{ old('username') }}"
             class="form-control @error('username') is-invalid @enderror" required>
      @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Email</label>
      <input type="email" name="email" value="{{ old('email') }}"
             class="form-control @error('email') is-invalid @enderror" required>
      @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Password</label>
        <input type="password" name="password"
               class="form-control @error('password') is-invalid @enderror" required>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">Confirm Password</label>
        <input type="password" name="password_confirmation" class="form-control" required>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Roles</label>
      <select name="roles[]" class="form-select @error('roles') is-invalid @enderror" multiple required>
        @foreach ($roles as $role)
          <option value="{{ $role }}" {{ collect(old('roles'))->contains($role) ? 'selected' : '' }}>{{ $role }}</option>
        @endforeach
      </select>
      <small class="text-muted">Tahan Ctrl (Cmd) untuk memilih lebih dari satu role.</small>
      @error('roles') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="mb-4">
      <label class="form-label fw-semibold">Account Status</label>
      <select name="account_status" class="form-select @error('account_status') is-invalid @enderror" required>
        <option value="pending"   {{ old('account_status', 'pending') === 'pending' ? 'selected' : '' }}>Pending (belum bisa login)</option>
        <option value="active"    {{ old('account_status') === 'active' ? 'selected' : '' }}>Active (approve, bisa login)</option>
        <option value="suspended" {{ old('account_status') === 'suspended' ? 'selected' : '' }}>Suspended (dinonaktifkan)</option>
      </select>
      @error('account_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <button type="submit" class="btn btn-primary">Simpan</button>
  </form>
</div>
@endsection
