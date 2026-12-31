<div class="modal modal-blur fade" id="video-revise-modal" tabindex="-1" aria-labelledby="video-revise-heading" aria-hidden="true" @if ($errors->revise->any()) data-open @endif>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ old('revise_id') ? route('videos.update', ['id' => old('revise_id')]) : '' }}" data-busy="Enregistrement…">
            @csrf
            @method('PUT')
            <input type="hidden" name="revise_id" value="{{ old('revise_id') }}">
            <div class="modal-header">
                <h5 class="modal-title" id="video-revise-heading">Modifier la vidéo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                @if ($errors->revise->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors->revise->all() as $message)
                            <div>{{ $message }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="video-revise-title">Titre</label>
                    <input id="video-revise-title" class="form-control" type="text" name="revise_title" value="{{ old('revise_title') }}" required>
                </div>
                <div>
                    <label class="form-label" for="video-revise-description">Description</label>
                    <textarea id="video-revise-description" class="form-control" name="revise_description" rows="4" required>{{ old('revise_description') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
