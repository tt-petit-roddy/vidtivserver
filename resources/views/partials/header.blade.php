{{-- partials/header.blade.php --}}
<header class="navbar navbar-expand-md d-print-none" >
    <div class="container-xl">
        <!-- BEGIN NAVBAR TOGGLER -->
        <!-- button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-menu" aria-controls="navbar-menu" aria-expanded="false" aria-label="Toggle primary navigation">
            <span class="navbar-toggler-icon"></span>
        </button -->
        <!-- END NAVBAR TOGGLER -->


        <!-- BEGIN NAVBAR LOGO -->
        <div  class="navbar-brand navbar-brand-autodark d-none-navbar-horizontal pe-0 pe-md-3">
            <a href="{{ route('dashboard') }}" aria-label="VidTIV">
                <img src="{{ asset('images/logos/vicon.png') }}" alt="vidTiv" style="height:30px; aspect-ratio:1/1; object-fit:contain;"/>VidTiv
            </a>
        </div>
        <!-- END NAVBAR LOGO -->
        @auth
            @php($user = auth()->user())
            <div class="navbar-nav flex-row order-md-last">
                <!-- BEGIN USER MENU -->
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link d-flex lh-1 p-0 px-2" data-bs-toggle="dropdown" aria-label="Open user menu">
                        <img
                            src="{{ asset('storage/'.$user->avatar) }}"
                            class="avatar avatar-sm"
                            alt="{{ $user->name }}"
                        >
                        <div class="d-none d-xl-block ps-2">
                            <div>{{ $user->name }}</div>
                            <div class="mt-1 small text-secondary">{{ $user->profil }}</div>
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                        <!-- div class="dropdown-header">
                            <div class="fw-semibold">{{ $user->name }}</div>
                            <div class="small text-secondary">{{ $user->email }}</div>
                            <div class="small text-secondary">{{ $user->profil }}</div>
                        </div -->
                        <!-- a class="dropdown-item" href="#">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon dropdown-item-icon icon-2"><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0" /><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" /></svg>
                            Profil
                        </a -->
                        <!-- div class="dropdown-divider"></div -->
                        <!-- a class="dropdown-item" href="#">Param&egrave;tres </a -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon dropdown-item-icon icon-2">
                                    <path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2" />
                                    <path d="M9 12h12l-3 -3" />
                                    <path d="M18 15l3 -3" />
                                </svg>
                                Se déconnecter
                            </button>
                        </form>
                    </div>
                </div>
                <!-- END USER MENU -->
            </div>
        @endauth

    </div>
</header>
