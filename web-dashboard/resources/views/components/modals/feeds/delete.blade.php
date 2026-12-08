<!-- Modal Delete -->
<div class="modal fade" id="delete-{{$feed->id}}" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteLabel">Delete Feeds<br> <b>"{{ $feed->title }}"</b></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <p>Apakah anda yakin ingin menghapus feeds <b>"{{ $feed->title }}"</b>?</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
                <form action="{{ route('feeds.destroy', $feed->id) }}" method="post">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-primary" value="Delete">Yes</button>
                </form>
            </div>
        </div>
    </div>
</div>