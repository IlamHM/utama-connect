@extends('layouts.app')

@section('title', 'Forums Content')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="fw-bold fs-3 text-dark">Forums Content</h1>
  <button type="button" class="btn btn-primary d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#create">
    <span class="material-icons me-2">add</span> Add New Forum
  </button>
  @include('components.modals.forum.create')
</div>

<form method="GET" action="{{ route('forum.index') }}" class="row g-2 mb-3">
  <div class="col-md-5">
    <div class="input-group input-group-sm">
      <span class="input-group-text material-icons">search</span>
      <input type="text" name="search" class="form-control" value="{{ $search ?? '' }}" placeholder="Cari judul, isi, atau nama penulis...">
      <button class="btn btn-primary" type="submit">Cari</button>
      @if (!empty($search))
        <a href="{{ route('forum.index') }}" class="btn btn-outline-secondary">Reset</a>
      @endif
    </div>
  </div>
</form>

<div class="card-modern p-0">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>No</th>
          <th>Posted By</th>
          <th>Title</th>
          <th>Posted</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($forums as $forum)
        <tr>
          <td>{{ $forums->firstItem() + $loop->iteration - 1 }}</td>
          <td>
            {{ optional($users->firstWhere('id', $forum->user_id))->name ?? 'Unknown' }}
          </td>
          <td>{{ $forum->title }}</td>
          <td class="text-muted">{{ $forum->updated_at->diffForHumans() }}</td>
          <td class="text-center">
            <a href="{{ route('forum.show', $forum->id) }}" class="btn btn-sm btn-outline-primary me-1">View</a>
            <button type="button" class="btn btn-sm btn-warning text-white me-1" data-bs-toggle="modal" data-bs-target="#update-{{ $forum->id }}">
              Edit
            </button>
            @include('components.modals.forum.update')

            <button type="button" class="btn btn-sm btn-danger text-white" data-bs-toggle="modal" data-bs-target="#delete-{{ $forum->id }}">
              Delete
            </button>
            @include('components.modals.forum.delete')
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="5" class="text-center text-muted py-4">
            @if (!empty($search))
              Tidak ada forum yang cocok dengan pencarian "{{ $search }}".
            @else
              There is no data for Forum yet.
            @endif
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
    <div class="d-flex justify-content-center mt-4">
      {{ $forums->links('pagination::bootstrap-5') }}
    </div>
  </div>
</div>

@endsection
