@extends('layouts.app')

@section('title', 'Feeds Content')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="fw-bold fs-3 text-dark">Feeds Content</h1>
  <button type="button" class="btn btn-primary d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
    <span class="material-icons me-2">add</span> Add New Feeds
  </button>
  @include('components.modals.feeds.create')
</div>

<form method="GET" action="{{ route('feeds.index') }}" class="row g-2 mb-3">
  <div class="col-md-5">
    <div class="input-group input-group-sm">
      <span class="input-group-text material-icons">search</span>
      <input type="text" name="search" class="form-control" value="{{ $search ?? '' }}" placeholder="Cari judul, isi, atau nama penulis...">
      <button class="btn btn-primary" type="submit">Cari</button>
      @if (!empty($search))
        <a href="{{ route('feeds.index') }}" class="btn btn-outline-secondary">Reset</a>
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
        @forelse ($feeds as $feed)
        <tr>
          <td>{{ $feeds->firstItem() + $loop->iteration - 1 }}</td>
          <td>{{ optional($users->firstWhere('id', $feed->user_id))->name ?? 'Unknown' }}</td>
          <td>{{ $feed->title }}</td>
          <td class="text-muted">{{ $feed->updated_at->diffForHumans() }}</td>
          <td class="text-center">
            <a href="{{ route('feeds.show', $feed->id) }}" class="btn btn-sm btn-outline-primary me-1">View</a>
            <button type="button" class="btn btn-sm btn-warning text-white me-1" data-bs-toggle="modal" data-bs-target="#update-{{ $feed->id }}">Edit</button>
            @include('components.modals.feeds.update')
            <button type="button" class="btn btn-sm btn-danger text-white" data-bs-toggle="modal" data-bs-target="#delete-{{ $feed->id }}">Delete</button>
            @include('components.modals.feeds.delete')
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="5" class="text-center text-muted py-4">There is no data for Feeds yet.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
    <div class="d-flex justify-content-center mt-4">
      {{ $feeds->links('pagination::bootstrap-5') }}
    </div>
  </div>
</div>

@endsection
