@php($channels = \App\Http\Controllers\VideoController::officialChannels())
@php($maxBytes = \App\Http\Controllers\VideoController::maxBytes())
<div class="modal modal-blur fade" id="video-upload-modal" tabindex="-1" aria-labelledby="video-upload-title" aria-hidden="true" @if ($errors->video->any()) data-open @endif>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('videos.store') }}" enctype="multipart/form-data" data-busy="Envoi en cours…">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="video-upload-title">Ajouter Vidéo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                @if ($errors->video->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors->video->all() as $message)
                            <div>{{ $message }}</div>
                        @endforeach
                    </div>
                @endif
                @if (! $channels)
                    <div class="alert alert-warning">Aucune chaîne officielle. Ajoutez d’abord une chaîne officielle.</div>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="video-channel">Chaîne</label>
                    <select id="video-channel" class="form-select" name="channel_id" required>
                        <option value="">Choisir…</option>
                        @foreach ($channels as $id => $name)
                            <option value="{{ $id }}" @selected(old('channel_id') == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="video-title">Titre</label>
                    <input id="video-title" class="form-control" type="text" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="video-description">Description</label>
                    <textarea id="video-description" class="form-control" name="description" rows="3" required>{{ old('description') }}</textarea>
                </div>
                <div>
                    <label class="form-label" for="video-file">Fichier vidéo</label>
                    <input id="video-file" class="form-control" type="file" name="video" accept=".mp4,.mov,.avi,.mkv" data-max-bytes="{{ $maxBytes }}" required>
                    <div class="form-hint">MP4, MOV, AVI ou MKV, {{ intdiv($maxBytes, 1024 * 1024) }} Mo maximum.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary" @disabled(! $channels)>Envoyer la vidéo</button>
            </div>
        </form>
    </div>
</div>
