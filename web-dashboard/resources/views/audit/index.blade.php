@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fw-bold fs-3 text-dark">Audit Log</h1>
    <small class="text-muted">Jejak semua tindakan admin - approve/suspend user, moderasi konten, CRUD feeds/forum.</small>
  </div>
</div>

<div class="card-modern p-0">
  <div class="card-body border-bottom">
    <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label mb-0 small text-muted">Cari (aksi / detail / nama admin)</label>
        <input type="text" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="mis. suspend, hide, nama admin...">
      </div>
      <div class="col-md-3">
        <label class="form-label mb-0 small text-muted">Kategori aksi</label>
        <select name="action" class="form-select form-select-sm">
          <option value="">Semua</option>
          @foreach ($actions as $a)
            <option value="{{ $a }}" @selected($actionFilter === $a)>{{ $a }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <a href="{{ route('audit-logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Waktu</th>
          <th>Admin</th>
          <th>Aksi</th>
          <th>Target</th>
          <th>Detail</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($logs as $log)
        <tr>
          <td class="text-nowrap text-muted small">{{ $log->created_at->format('d M Y H:i:s') }}</td>
          <td class="text-nowrap">{{ $log->admin?->name ?? ' sistem' }}</td>
          <td><span class="badge text-bg-dark">{{ $log->action }}</span></td>
          <td class="text-nowrap small text-muted">{{ $log->target_type }} #{{ $log->target_id }}</td>
          <td>{{ $log->detail }}</td>
          <td class="text-nowrap small text-muted">{{ $log->ip ?? '-' }}</td>
        </tr>
        @empty
        <tr>
          <td colspan="6" class="text-center text-muted py-4">Belum ada aktivitas admin yang tercatat.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="d-flex justify-content-center mt-4">
    {{ $logs->links('pagination::bootstrap-5') }}
  </div>
</div>

@endsection
