<!-- Modal Create -->
<div class="modal fade" id="create" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="staticBackdropLabel">Input New Forum</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
          <form action="{{ route('forum.store') }}" method="post" enctype="multipart/form-data">
            @csrf
              <div class="modal-body">
                <div class="row mb-3">
                  <label for="title" class="col-md-3 col-form-label text-md-end">{{ __('Judul Forum') }}</label>

                  <div class="col-md-9">
                      <input id="title" type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title') }}" required autocomplete="title" autofocus>

                      @error('title')
                          <span class="invalid-feedback" role="alert">
                              <strong>{{ $message }}</strong>
                          </span>
                      @enderror
                  </div>
                </div>
                <div class="row mb-3">
                  <label for="media" class="col-md-3 col-form-label text-md-end">{{ __('Gambar') }}</label>

                  <div class="col-md-9">
                      <input id="media" type="file" class="form-control @error('media') is-invalid @enderror" name="media" value="{{ old('media') }}" required autocomplete="media" autofocus>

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
                    <textarea class="form-control" id="content"  name="content" value="{{ old('content') }}" required autocomplete="content" rows="4" autofocus></textarea>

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
                <button type="submit" class="btn btn-primary">Submit</button>
              </div>
            </form>
          </div>
        </div>
    </div>

