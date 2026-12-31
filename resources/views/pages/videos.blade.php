{{-- pages/videos.blade.php --}}
@extends('layouts.app')
@section('content')
    <div class="container-xl">
        @include('partials.vtv-table', ['table' => 'videos', 'title' => 'Vidéos', 'rows' => $rows])
    </div>
@endsection
