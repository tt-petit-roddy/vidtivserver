<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>
    @vite('resources/js/app.js')
</head>
<body>
    <div class="page">
        <div class="sticky-top">
            @include('partials.header')
            @include('partials.menu')
        </div>
        <div class="page-wrapper">
            <div class="page-body">
                <div class="container-xl">
                    @auth
                        <form method="POST" action="{{ route('vtv.refresh') }}" class="mb-3">
                            @csrf
                            <button type="submit" class="btn btn-primary">Actualiser les données VTV</button>
                        </form>
                    @endauth
                    @if (session('success'))
                        <div class="alert alert-success" role="status">{{ session('success') }}</div>
                    @endif
                    @error('vtv')
                        <div class="alert alert-danger" role="alert">{{ $message }}</div>
                    @enderror
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
</body>
</html>
