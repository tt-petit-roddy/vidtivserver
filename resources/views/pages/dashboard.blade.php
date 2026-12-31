{{-- pages/dashboard.blade.php --}}
@extends('layouts.app')
@section('content')
    <div class="page-wrapper">
        <!-- BEGIN PAGE HEADER -->
        <!-- BEGIN PAGE HEADER -->

        <!-- END PAGE HEADER -->
        <!-- END PAGE HEADER -->

        <!-- BEGIN PAGE BODY -->
        <main id="content" class="page-body">
            <div class="container-xl">
                <div class="row row-deck row-cards">

                    <div class="col-12">
                        <div class="row row-cards">
                            <div class="col-sm-6 col-lg-3">
                                <x-stat-card :total="$channels->total()" label="Chaînes" :today="$channelsToday" today-label="créés aujourd'hui" color="red">
                                    <x-slot:icon>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon icon-1"><path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3 9a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2l0 -9" /><path d="M16 3l-4 4l-4 -4" /></svg>
                                    </x-slot>
                                </x-stat-card>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <x-stat-card :total="$videoTotal" label="Vidéos" :today="$videosNew" today-label="à valider" color="green">
                                    <x-slot:icon>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon icon-1"><path d="M4 19a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M15 19a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M17 17h-11v-14h-2" /><path d="M6 5l14 1l-1 7h-13" /></svg>
                                    </x-slot>
                                </x-stat-card>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <x-stat-card total="---" label="Partages" today="---" today-label="aujourd'hui" color="x">
                                    <x-slot:icon>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon icon-1"><path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3 12a3 3 0 1 0 6 0a3 3 0 1 0 -6 0" /><path d="M15 6a3 3 0 1 0 6 0a3 3 0 1 0 -6 0" /><path d="M15 18a3 3 0 1 0 6 0a3 3 0 1 0 -6 0" /><path d="M8.7 10.7l6.6 -3.4" /><path d="M8.7 13.3l6.6 3.4" /></svg>
                                    </x-slot>
                                </x-stat-card>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <x-stat-card total="---" label="Likes" today="---" today-label="aujourd'hui" color="blue">
                                    <x-slot:icon>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon icon-1"><path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M7 11v8a1 1 0 0 1 -1 1h-2a1 1 0 0 1 -1 -1v-7a1 1 0 0 1 1 -1h3a4 4 0 0 0 4 -4v-1a2 2 0 0 1 4 0v5h3a2 2 0 0 1 2 2l-1 5a2 3 0 0 1 -2 2h-7a3 3 0 0 1 -3 -3" /></svg>
                                    </x-slot>
                                </x-stat-card>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Partage via r&eacute;seaux sociaux</h3>
                            </div>
                            <div class="table-responsive">
                                <table class="table card-table table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>R&eacute;seau</th>
                                            <th colspan="2">partages</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Facebook</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Youtube</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Instagram</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>TikTok</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Twitter</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Vimeo</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Pinterest</td>
                                            <td>-</td>
                                            <td class="w-50">
                                                <div class="progress progress-xs">
                                                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-12 col-lg-8">
                        @include('partials.vtv-table', ['table' => 'users', 'title' => 'Utilisateurs', 'rows' => $users])
                    </div>
                    <div class="col-12">
                        @include('partials.vtv-table', ['table' => 'channels', 'title' => 'Chaînes', 'rows' => $channels])
                    </div>
                </div>



            </div>



        </main>
        <!-- END PAGE BODY -->


    </div>
@endsection
