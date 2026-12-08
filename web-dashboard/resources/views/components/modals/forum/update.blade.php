<!-- Modal Update -->
<div class="modal fade" id="update-{{$forum->id}}" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="updateLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="updateLabel">Update Forum <br> <b>"{{ $forum->title }}"</b></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('forum.update', $forum->id) }}" method="post" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row mb-3">
                    <label for="title" class="col-md-3 col-form-label text-md-end">{{ __('Judul Forum') }}</label>

                    <div class="col-md-9">
                        <input id="title" type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ $forum->title }}" required autocomplete="title" autofocus>

                        @error('title')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                    </div>
                    <div class="row mb-3">
                    <label for="media" class="col-md-3 col-form-label text-md-end">{{ __('Media') }}</label>

                    <div class="col-md-9">
                        <input id="media" type="file" class="form-control @error('media') is-invalid @enderror" name="media" value="{{ $forum->media }}" required autocomplete="media" autofocus>
                        <!-- Display existing image if available -->
                        @if($forum->media)
                            <div class="mb-3">
                                <img src="{{ asset($forum->media) }}" alt="Current Image/Video" width="150">
                            </div>
                        @endif
                        @error('media')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                    </div>
                    <div class="row mb-3">
                    <label for="content" class="col-md-3 col-form-label text-md-end">{{ __('Deskripsi Forum') }}</label>

                    <div class="col-md-9">
                        <textarea class="form-control" id="content"  name="content" required autocomplete="content" rows="4" autofocus>{{ $forum->content }}</textarea>

                        @error('content')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" value="Update">Save Changes</button>
                </div>
                </form>
            </div>
        </div>
    </div>
</div>

