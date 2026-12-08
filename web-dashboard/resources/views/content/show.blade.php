@extends('layouts.app')

@section('title', 'View Feed Details')

@section('content')
<div class="d-flex align-items-center mb-4">
  <a href="{{ route('feeds.index') }}" class="btn btn-outline-secondary d-flex align-items-center me-3">
    <span class="material-icons me-1">arrow_back</span> Back
  </a>
  <h1 class="fw-bold fs-3 text-dark mb-0">Feed Details</h1>
</div>

<div class="card-modern p-4 mb-4">
  <div class="d-flex align-items-start justify-content-between border-bottom pb-3 mb-4">
    <div class="d-flex align-items-center">
      <div class="user-initials me-3 d-flex align-items-center justify-content-center bg-primary text-white fw-bold" style="width: 48px; height: 48px; border-radius: 50%;">
        {{ strtoupper(substr(optional($users->firstWhere('id', $feed->user_id))->name ?? 'U', 0, 2)) }}
      </div>
      <div>
        <h2 class="h5 fw-bold text-dark mb-1">{{ $feed->title }}</h2>
        <p class="text-muted small mb-0">
          Posted by <strong class="text-dark">{{ optional($users->firstWhere('id', $feed->user_id))->name ?? 'Unknown' }}</strong> 
          • {{ $feed->created_at->format('M d, Y \a\t h:i A') }}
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

  <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    @if(!empty($feed->sentiment))
      @php
        $sentiment = strtolower(trim($feed->sentiment));
        $badgeClass = 'bg-secondary';
        if (in_array($sentiment, ['positive', 'good', 'joy'])) $badgeClass = 'bg-success text-white';
        elseif (in_array($sentiment, ['negative', 'bad', 'anger', 'sad'])) $badgeClass = 'bg-danger text-white';
        elseif (in_array($sentiment, ['neutral', 'normal'])) $badgeClass = 'bg-info text-dark';
      @endphp
      <span class="badge {{ $badgeClass }} px-2.5 py-1.5 fw-semibold text-uppercase fs-7 rounded d-inline-flex align-items-center">
        <span class="material-icons fs-6 me-1">analytics</span> Sentiment: {{ $feed->sentiment }}
      </span>
    @endif

    @if(!empty($feed->tags))
      @php
        // Checks if tags row is stored as JSON array string or comma-separated list
        $tagsArray = is_array($feed->tags) ? $feed->tags : (is_string($feed->tags) && str_starts_with($feed->tags, '[') ? json_decode($feed->tags, true) : explode(',', $feed->tags));
      @endphp
      @foreach($tagsArray as $tag)
        @if(!empty(trim($tag)))
          <span class="badge bg-light text-primary border border-primary px-2 py-1 rounded">
            #{{ ltrim(trim($tag), '#') }}
          </span>
        @endif
      @endforeach
    @endif
  </div>

  @if(!empty($feed->media))
    <div class="feed-media mb-4 text-center bg-light rounded p-2" style="max-height: 400px; overflow: hidden;">
      <img src="{{ asset($feed->media) }}" alt="{{ $feed->title }}" class="img-fluid rounded" style="max-height: 380px; object-fit: contain;">
    </div>
  @endif

  <div class="feed-body px-2 mb-4">
    <div class="text-dark lh-base" style="white-space: pre-line;">
      {{ $feed->content }}
    </div>
  </div>

  <div class="d-flex align-items-center border-top pt-3">
    <div class="text-muted d-flex align-items-center me-3">
      <span class="material-icons me-1 text-danger">favorite</span>
      <span class="fw-semibold">Likes ({{ $likesCount }})</span>
    </div>

    <div class="text-muted d-flex align-items-center ms-2">
      <span class="material-icons me-1">chat_bubble_outline</span>
      <span class="fw-semibold">Comments ({{ $comments->count() }})</span>
    </div>
  </div>
</div>

<div class="card-modern p-4 mb-4">
  <h3 class="h6 fw-bold text-dark mb-4">Comment Section</h3>

  <form action="{{ route('feeds.comments.store', $feed->id) }}" method="POST" class="mb-4">
    @csrf
    <input type="hidden" name="content_id" value="{{ $feed->id }}">
    <div class="input-group">
      <input type="text" name="comment" class="form-control" placeholder="Write a comment..." required>
      <button class="btn btn-primary" type="submit">Post</button>
    </div>
  </form>

  <div class="comments-list">
    @forelse($comments as $comment)
      <div class="d-flex align-items-start justify-content-between p-3 mb-2 rounded bg-light">
        <div class="d-flex align-items-start">
          <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 36px; height: 36px; font-size: 14px;">
            {{ strtoupper(substr($comment->user->name ?? 'U', 0, 2)) }}
          </div>
          <div>
            <div class="mb-1">
              <strong class="text-dark small me-2">{{ $comment->user->name ?? 'User' }}</strong>
              <small class="text-muted">{{ $comment->created_at->diffForHumans() }}</small>
            </div>
            <p class="text-dark small mb-0">{{ $comment->comment }}</p>
          </div>
        </div>

        @if($comment->user_id === Auth::id() || Auth::user()->can('delete-comments-feeds'))
          <form action="{{ route('feeds.comments.destroy', [$feed->id, $comment->id]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this comment?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-link text-danger p-0 border-0" title="Delete Comment">
              <span class="material-icons fs-5">delete_outline</span>
            </button>
          </form>
        @endif
      </div>
    @empty
      <div class="text-center py-3 text-muted small">
        No comments yet. Start the conversation!
      </div>
    @endforelse
  </div>
</div>

@include('components.modals.feeds.create')
@include('components.modals.feeds.update')
@include('components.modals.feeds.delete')

@endsection