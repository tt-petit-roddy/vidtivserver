@extends('layouts.app')

@section('content')
    <div class="container-xl">
        @include('partials.vtv-table', ['table' => $table, 'title' => $title, 'rows' => $rows])
    </div>
@endsection
