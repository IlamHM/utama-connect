@extends('layouts.app')

@section('title', 'View Feed Details')

@section('content')
<div class="d-flex align-items-center mb-4">
  <a href="{{ route('feeds.index') }}" class="btn btn-outline-secondary d-flex align-items-center me-3">
    <span class="material-icons me-1">arrow_back</span> Back
  </a>
  <h1 class="fw-bold fs-3 text-dark mb-0">Feed Details</h1>
</div>

<div class="card-modern p-4">
  <div class="d-flex align-items-start justify-content-between border-bottom pb-3 mb-4">
    <div class="d-flex align-items-center">
      <div class="user-initials me-3 d-flex align-items-center justify-content-center bg-primary text-white font-weight-bold" style="width: 48px; height: 48px; border-radius: 50%;">
        {{ strtoupper(substr(optional($users->firstWhere('id', $feed->user_id))->name ?? 'U', 0, 2)) }}
      </div>
      <div>
        <h2 class="h5 fw-bold text-dark mb-1">{{ $feed->title }}</h2>
        <p class="text-muted small mb-0">
          Posted by <strong class="text-dark">{{ optional($users->firstWhere('id', $feed->user_id))->name ?? 'Unknown' }}</strong> 
          • {{ $feed->created_at->format('M d, Y \a\t h:i A') }} ({{ $feed->updated_at->diffForHumans() }})
        </p>
      </div>
    </div>

    <div>
      <button type="button" class="btn btn-sm btn-warning text-white me-1" data-bs-toggle="modal" data-bs-target="#update-{{ $feed->id }}">
        <span class="material-icons fs-6 align-middle">edit</span> Edit
      </button>
      <button type="button" class="btn btn-sm btn-danger text-white" data-bs-toggle="modal" data-bs-target="#delete-{{ $feed->id }}">
        <span class="material-icons fs-6 align-middle">delete</span> Delete
      </button>
    </div>
  </div>

  <div class="feed-body px-2">
    <h3 class="small text-uppercase text-muted fw-bold tracking-wider mb-2">Content</h3>
    <div class="text-dark lh-base" style="white-space: pre-line;">
      {{ $feed->content }}
    </div>
  </div>
</div>

@include('components.modals.feeds.create')
@include('components.modals.feeds.update')
@include('components.modals.feeds.delete')

@endsection