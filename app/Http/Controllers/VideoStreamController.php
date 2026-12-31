<?php

namespace App\Http\Controllers;

use App\Services\Mxi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Relays HLS files on our own origin: the streaming server sends no CORS headers. */
class VideoStreamController extends Controller
{
    public function __invoke(Mxi $mxi, string $id, string $file)
    {
        abort_unless(DB::connection('vtv_store')->table('store_videos')->where('id', $id)->exists(), 404);

        try {
            $response = Http::timeout(30)->get(Str::replaceLast('playlist.m3u8', $file, $mxi->streamUrl($id)));
        } catch (ConnectionException $exception) {
            report($exception);
            abort(502);
        }

        abort_if($response->status() === 404, 404);
        abort_unless($response->successful(), 502);

        return response($response->body(), 200, [
            'Content-Type' => Str::endsWith($file, '.m3u8') ? 'application/vnd.apple.mpegurl' : 'video/mp2t',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
