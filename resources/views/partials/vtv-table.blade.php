@php($columns = \App\Tables\Tables::columns($table))
@php($actions = \App\Tables\Tables::actions($table))
<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ $title }}</h3>
        @if ($table === 'channels')
            <div class="card-actions">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#channel-modal">Ajouter Chaîne Officiel</button>
            </div>
        @endif
        @if ($table === 'videos')
            <div class="card-actions">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#video-upload-modal">Ajouter Vidéo</button>
            </div>
            @if ($errors->revise->any())
                {{-- Must precede the row links: app.js clicks the first trigger to reopen the modal. --}}
                <button type="button" hidden data-bs-toggle="modal" data-bs-target="#video-revise-modal"></button>
            @endif
        @endif
    </div>
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <label for="{{ $table }}-per-page">Entrées</label>
            <input id="{{ $table }}-per-page" class="form-control form-control-sm w-auto" type="number" name="per_page" min="1" max="100" value="{{ request('per_page', 8) }}">
            <label for="{{ $table }}-search">Rechercher</label>
            <input id="{{ $table }}-search" class="form-control form-control-sm w-auto" type="search" name="search" value="{{ request('search') }}">
            <button type="submit" class="btn btn-sm">Appliquer</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ $column['label'] }}</th>
                    @endforeach
                    @if ($actions)
                        <th>Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($columns as $column)
                            <td>
                                @if ($column['type'] === 'date' && ! empty($row[$column['key']]))
                                    {{ \Carbon\Carbon::parse($row[$column['key']])->format('d M Y') }}
                                @else
                                    {{ $row[$column['key']] ?? '' }}
                                @endif
                                @if ($table === 'videos' && $column['key'] === 'name')
                                    <div>
                                        <a href="#" class="small" data-bs-toggle="modal" data-bs-target="#video-modal"
                                           data-stream="{{ route('videos.stream', ['id' => $row['source_id'], 'file' => 'playlist.m3u8']) }}"
                                           data-title="{{ $row['name'] }}">&#9654; Regarder</a>
                                        <a href="#" class="small ms-2" data-bs-toggle="modal" data-bs-target="#video-revise-modal"
                                           data-action="{{ route('videos.update', ['id' => $row['source_id']]) }}"
                                           data-id="{{ $row['source_id'] }}"
                                           data-title="{{ $row['name'] }}"
                                           data-description="{{ $row['description'] }}">&#9998; Modifier</a>
                                    </div>
                                @endif
                            </td>
                        @endforeach
                        @if ($actions)
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @foreach ($actions as $state => $label)
                                            <form method="POST" action="{{ route('table.action', ['table' => $table, 'id' => $row['source_id']]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" name="action" value="{{ $state }}" class="dropdown-item">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + ($actions ? 1 : 0) }}">Aucune donnée. Actualisez les données VTV.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span>{{ $rows->total() }} entrées</span>
        <div class="d-flex gap-2">
            @if ($rows->previousPageUrl())
                <a class="btn btn-sm" href="{{ $rows->previousPageUrl() }}">Précédent</a>
            @endif
            @if ($rows->nextPageUrl())
                <a class="btn btn-sm" href="{{ $rows->nextPageUrl() }}">Suivant</a>
            @endif
        </div>
    </div>
</div>
@if ($table === 'videos')
    @include('partials.video-modal')
    @include('partials.video-upload-modal')
    @include('partials.video-revise-modal')
@endif
@if ($table === 'channels')
    @include('partials.channel-modal')
@endif
