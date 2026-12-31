<div class="modal modal-blur fade" id="channel-modal" tabindex="-1" aria-labelledby="channel-modal-title" aria-hidden="true" @if ($errors->channel->any()) data-open @endif>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('channels.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="owner" value="{{ \App\Http\Controllers\ChannelController::OFFICIAL_OWNER }}">
            <div class="modal-header">
                <h5 class="modal-title" id="channel-modal-title">Ajouter Chaîne Officiel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                @if ($errors->channel->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors->channel->all() as $message)
                            <div>{{ $message }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="channel-title">Nom de la chaîne</label>
                    <input id="channel-title" class="form-control" type="text" name="title" maxlength="20" value="{{ old('title') }}" required>
                </div>
                @foreach (['category' => 'Catégorie', 'country' => 'Pays'] as $field => $label)
                    <div class="mb-3">
                        <label class="form-label" for="channel-{{ $field }}">{{ $label }}</label>
                        <select id="channel-{{ $field }}" class="form-select" name="{{ $field }}" required>
                            <option value="">Choisir…</option>
                            @foreach (\App\Http\Controllers\ChannelController::options($field) as $code => $name)
                                <option value="{{ $code }}" @selected(old($field) === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div>
                    <label class="form-label" for="channel-avatar">Avatar</label>
                    <input id="channel-avatar" class="form-control" type="file" name="avatar" accept=".png,.jpg,.jpeg,.gif" required>
                    <div class="form-hint">PNG, JPEG, JPG ou GIF, 95 Ko maximum.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Créer la chaîne</button>
            </div>
        </form>
    </div>
</div>
