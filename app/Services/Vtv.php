<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Vtv
{
    private static function http()
    {
        return Http::baseUrl(config('services.vtv.url'))->acceptJson()->timeout(15);
    }

    // Generic calls: these reach any endpoint
    public static function get(string $path, array $query = [])
    {
        return self::http()->get($path, $query ?: null)->throw()->json();
    }

    public static function post(string $path, array $data = [])
    {
        return self::http()->post($path, $data)->throw()->json();
    }

    // Shortcuts
    public static function status() { return self::get('/'); }
    public static function channels(array $filters = []) { return self::get('/channel/', $filters); }
    public static function channelsByIds(array $ids)
    {
        if ($ids === []) {
            throw new InvalidArgumentException('At least one channel ID is required.');
        }

        return self::get('/channel/'.implode(',', array_map('rawurlencode', $ids)));
    }
    public static function channelState(string $id) { return self::get('/channel/state/'.rawurlencode($id)); }
    public static function setChannelState(string $id, string $state) { return self::post('/channel/state/'.rawurlencode($id).'/'.rawurlencode($state)); }
    public static function videoCounts() { return self::get('/channel/videos'); }
    public static function videos(array $filters = []) { return self::get('/vtv/', $filters); }
    public static function video(string $id) { return self::get('/vtv/'.rawurlencode($id)); }
    public static function videoState(string $id) { return self::get('/vtv/state/'.rawurlencode($id)); }
    public static function createChannel(array $data) { return self::post('/channel/new/', $data); }
    public static function createVideo(array $data) { return self::post('/vtv/up/', $data); }
    public static function setVideoState(string $id, string $state) { return self::post('/vtv/state/'.rawurlencode($id).'/'.rawurlencode($state)); }
    public static function reviseVideo(string $id, array $data) { return self::post('/vtv/rev/'.rawurlencode($id), $data); }
    public static function videosCreatedSince(string $createdAt) { return self::get('/vtv/upward/', ['created_at' => $createdAt]); }
    public static function users() { return self::get('/users/'); }
    public static function usersPage(int $startRow = 0, int $numberOfResults = 100) { return self::get('/users/2/', ['start_row' => $startRow, 'number_of_results' => $numberOfResults]); }
    public static function videosOfChannels(array $ids)
    {
        // FastAPI expects channel=10&channel=11, not channel[0]=10
        $query = collect($ids)->map(fn ($id) => 'channel='.urlencode($id))->implode('&');

        return self::get("/vtv/channel?{$query}");
    }
}
