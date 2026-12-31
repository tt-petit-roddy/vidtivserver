<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\VideoStreamController;
use App\Services\VtvStore;
use App\Tables\Tables;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/', function (Request $request) {
        $videos = Tables::rows('videos');

        return view('pages.dashboard', [
            'users' => Tables::paginate('users', $request),
            'channels' => Tables::paginate('channels', $request),
            'channelsToday' => Tables::rows('channels')->filter(
                fn ($channel) => ! empty($channel['created_at'])
                    && Carbon::parse($channel['created_at'])->setTimezone(config('app.timezone'))->isToday()
            )->count(),
            'videoTotal' => $videos->count(),
            'videosNew' => $videos->filter(fn ($video) => strcasecmp($video['status'], 'new') === 0)->count(),
        ]);
    })->name('dashboard');
    Route::get('/allvideo', fn (Request $request) => view('pages.videos', [
        'rows' => Tables::paginate('videos', $request),
    ]))->name('allvideo');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/videos/{id}/hls/{file}', VideoStreamController::class)
        ->where('file', 'playlist\.m3u8|[A-Za-z0-9_-]+\.ts')
        ->name('videos.stream');

    Route::post('/channels', [ChannelController::class, 'store'])->name('channels.store');
    Route::post('/videos', [VideoController::class, 'store'])->name('videos.store');
    Route::put('/videos/{id}', [VideoController::class, 'update'])->name('videos.update');

    Route::post('/vtv/refresh', function (VtvStore $store) {
        try {
            $store->refresh();
        } catch (ConnectionException | RequestException | UnexpectedValueException | JsonException $exception) {
            report($exception);

            return back()->withErrors(['vtv' => 'Impossible d’actualiser les données VTV. Veuillez réessayer.'.$exception->getMessage()]);
        }

        return back()->with('success', 'Les données VTV ont été actualisées.');
    })->name('vtv.refresh');

    foreach (['videos' => 'Vidéos', 'channels' => 'Chaînes', 'users' => 'Utilisateurs'] as $table => $title) {
        Route::get("/$table", fn (Request $request) => view('pages.list', [
            'table' => $table,
            'title' => $title,
            'rows' => Tables::paginate($table, $request),
        ]))->name($table);
    }

    Route::patch('/{table}/{id}/action', function (Request $request, VtvStore $store, string $table, string $id) {
        $validated = $request->validate(['action' => ['required', Rule::in(array_keys(Tables::actions($table)))]]);
        try {
            $store->setState($table, $id, $validated['action']);
        } catch (ConnectionException | RequestException | UnexpectedValueException | JsonException $exception) {
            report($exception);

            return back()->withErrors(['vtv' => 'Impossible de modifier le statut VTV. Veuillez réessayer.']);
        }

        return back()->with('success', 'Le statut a été mis à jour.');
    })->whereIn('table', ['videos', 'channels'])->name('table.action');
});
