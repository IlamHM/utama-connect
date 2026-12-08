@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>{{ __('Moderasi Konten') }}</h2>
                    <small class="text-muted">
                        Konten bersentimen <span class="badge text-bg-danger">negative</span> hasil analisis ML otomatis masuk daftar ini - keputusan akhir tetap di tangan admin.
                    </small>
                </div>
                @if (session('status'))
                    <div class="alert alert-success m-0 py-2" role="alert">{{ session('status') }}</div>
                @endif
            </div>

            {{-- Stat cards --}}
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card h-100 border-start border-danger border-4 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted font-weight-bold">Belum Ditinjau</h6>
                            <h2 class="card-title mb-0 font-weight-bold text-danger">{{ $stats['pending'] }}</h2>
                            <small class="text-muted">Konten negatif menunggu tinjauan</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 border-start border-secondary border-4 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted font-weight-bold">Disembunyikan</h6>
                            <h2 class="card-title mb-0 font-weight-bold">{{ $stats['hidden'] }}</h2>
                            <small class="text-muted">Tidak tampil di aplikasi</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 border-start border-warning border-4 shadow-sm">
                        <div class="card-body">
                            <h6 class="card-subtitle mb-2 text-muted font-weight-bold">Total Negatif</h6>
                            <h2 class="card-title mb-0 font-weight-bold">{{ $stats['total'] }}</h2>
                            <small class="text-muted">Seluruh konten sentimen negatif</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filters --}}
            <div class="card shadow-sm mb-4">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('moderation.index') }}" class="row g-2 align-items-end">
                        <div class="col-auto">
                            <label class="form-label mb-0 small text-muted">Tipe</label>
                            <select name="type" class="form-select form-select-sm">
                                <option value="" @selected($filters['type'] === '')>Semua</option>
                                <option value="feeds" @selected($filters['type'] === 'feeds')>Feeds</option>
                                <option value="forum" @selected($filters['type'] === 'forum')>Forum</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label mb-0 small text-muted">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="" @selected($filters['status'] === '')>Semua</option>
                                <option value="none" @selected($filters['status'] === 'none')>Belum ditinjau</option>
                                <option value="reviewed" @selected($filters['status'] === 'reviewed')>Sudah ditinjau</option>
                                <option value="hidden" @selected($filters['status'] === 'hidden')>Disembunyikan</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Review queue table --}}
            <div class="card shadow-sm">
                <div class="card-body">
                    @if ($contents->isEmpty())
                        <div class="text-center text-muted py-5">
                            <span class="material-icons" style="font-size:48px">verified</span>
                            <p class="mt-2 mb-0">Tidak ada konten yang perlu ditinjau. 🎉</p>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Konten</th>
                                    <th>Penulis</th>
                                    <th>Tipe</th>
                                    <th>Sentiment</th>
                                    <th>Status</th>
                                    <th>Dibuat</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contents as $item)
                                <tr @if($item->moderation_status === 'hidden') class="table-secondary" @endif>
                                    <td style="max-width: 360px;">
                                        <div class="fw-semibold text-truncate">{{ $item->title }}</div>
                                        <div class="text-muted small text-truncate">{{ Str::limit(strip_tags($item->content), 120) }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $item->user?->name ?? '-' }}</td>
                                    <td><span class="badge text-bg-light text-uppercase">{{ $item->content_type }}</span></td>
                                    <td><span class="badge text-bg-danger">negative</span></td>
                                    <td>
                                        @if ($item->moderation_status === 'hidden')
                                            <span class="badge text-bg-secondary">Disembunyikan</span>
                                        @elseif ($item->moderation_status === 'reviewed')
                                            <span class="badge text-bg-success">Sudah ditinjau</span>
                                        @else
                                            <span class="badge text-bg-warning text-dark">Belum ditinjau</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap text-muted small">{{ $item->created_at?->format('d M Y H:i') }}</td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            @if ($item->moderation_status === 'hidden')
                                                <form method="POST" action="{{ route('moderation.restore', $item) }}"
                                                      onsubmit="return confirm('Kembalikan konten ini ke aplikasi?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                                                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('moderation.hide', $item) }}"
                                                      onsubmit="return confirm('Sembunyikan konten ini dari aplikasi?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                                                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">Hide</button>
                                                </form>
                                                <form method="POST" action="{{ route('moderation.reviewed', $item) }}"
                                                      onsubmit="return confirm('Tandai sudah ditinjau dan biarkan tampil?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                                                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Sudah OK</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('moderation.destroy', $item) }}"
                                                  onsubmit="return confirm('HAPUS PERMANEN konten ini beserta komentar/like/vote-nya?')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="type" value="{{ $filters['type'] }}">
                                                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $contents->links() }}</div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
