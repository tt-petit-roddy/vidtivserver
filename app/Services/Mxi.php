<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class Mxi
{
    public function __construct(
        private ?string $userId = null,
        private ?string $deviceId = null,
        private ?string $token = null,
    ) {}

    private function http()
    {
        return Http::baseUrl(config('services.mxi.url'))
            ->withToken($this->token ?? config('services.mxi.token'))
            ->withHeaders([
                'u-user-id'   => $this->userId ?? config('services.mxi.user'),
                'x-device-id' => $this->deviceId ?? config('services.mxi.device'),
            ])
            ->acceptJson()
            ->timeout(1800); // video conversion can be slow
    }

    private function upload(string $path, string $field, array $files)
    {
        $request = $this->http();

        foreach ($files as $file) {
            $request->attach($field, fopen($file->getRealPath(), 'r'), $file->getClientOriginalName());
        }

        return $request->post($path)->throw()->json();
    }

    public function uploadDocument(UploadedFile $file) { return $this->upload('/doc/up', 'file', [$file]); }
    public function uploadDocuments(array $files) { return $this->upload('/docs/up', 'files', $files); }
    public function uploadVideo(UploadedFile $file) { return $this->upload('/video/up', 'file', [$file]); }
    public function uploadVideos(array $files) { return $this->upload('/videos/up', 'files', $files); }

    public function downloadDocument(string $id, string $saveTo): void
    {
        $this->http()->sink($saveTo)->get("/doc/down/{$id}")->throw();
    }

    public function downloadVideo(string $id, string $saveTo): void
    {
        $this->http()->sink($saveTo)->get("/video/down/{$id}")->throw();
    }

    public function streamInfo(string $id) { return $this->http()->get("/video/stream/{$id}")->throw()->json(); }

    public function streamUrl(string $id): string { return config('services.mxi.url')."/video/hls/{$id}/playlist.m3u8"; }
    public function thumbUrl(string $id): string { return config('services.mxi.url')."/video/thumb/{$id}"; }
}
