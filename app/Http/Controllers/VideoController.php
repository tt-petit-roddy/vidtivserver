<?php

namespace App\Http\Controllers;

use App\Services\Mxi;
use App\Services\Vtv;
use App\Services\VtvStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use JsonException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use UnexpectedValueException;

class VideoController extends Controller
{
    private const DEVICE_ID = 'web-management-portail';

    /** Channel ID => title, for the channels owned by the official account. */
    public static function officialChannels(): array
    {
        return app(VtvStore::class)->recordsFrom('store_channels')
            ->where('owner', ChannelController::OFFICIAL_OWNER)
            ->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)
            ->mapWithKeys(fn ($channel) => [$channel['id'] => $channel['title'] ?? $channel['id']])
            ->all();
    }

    /** Mxi accepts 100 MB; PHP may allow less (keep 1 MB of the request for the other fields). */
    public static function maxBytes(): int
    {
        return (int) min(100 * 1024 * 1024, UploadedFile::getMaxFilesize() - 1024 * 1024);
    }

    public function update(Request $request, VtvStore $store, string $id)
    {
        $data = $request->validateWithBag('revise', [
            'revise_title' => ['required', 'string'],
            'revise_description' => ['required', 'string'],
        ], [
            'revise_title.*' => 'Le titre est obligatoire.',
            'revise_description.*' => 'La description est obligatoire.',
        ]);

        try {
            $store->reviseVideo($id, $data['revise_title'], $data['revise_description']);
        } catch (ConnectionException | RequestException | UnexpectedValueException | JsonException $exception) {
            report($exception);

            return back()->withInput()->withErrors(['api' => 'Impossible de modifier la vidéo. Veuillez réessayer.'], 'revise');
        }

        return back()->with('success', 'La vidéo a été modifiée.');
    }

    public function store(Request $request, VtvStore $store)
    {
        $maxMegabytes = intdiv(self::maxBytes(), 1024 * 1024);

        $data = $request->validateWithBag('video', [
            'channel_id' => ['required', Rule::in(array_keys(self::officialChannels()))],
            'title' => ['required', 'string'],
            'description' => ['required', 'string'],
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska', 'max:'.intdiv(self::maxBytes(), 1024)],
        ], [
            'channel_id.*' => 'Choisissez une chaîne officielle.',
            'title.*' => 'Le titre est obligatoire.',
            'description.*' => 'La description est obligatoire.',
            'video.required' => 'Le fichier vidéo est obligatoire.',
            'video.mimetypes' => 'La vidéo doit être au format MP4, MOV, AVI ou MKV.',
            'video.*' => "L’envoi de la vidéo a échoué ({$maxMegabytes} Mo maximum).",
        ]);

        set_time_limit(0); // upload and conversion can be slow
        $videoId = null;

        try {
            $mxi = new Mxi(ChannelController::OFFICIAL_OWNER, self::DEVICE_ID, Str::random(36));
            $videoId = $mxi->uploadVideo($request->file('video'))['video_id'] ?? null;

            if (! is_string($videoId) || $videoId === '') {
                throw new UnexpectedValueException('The MXI API did not return a video ID.');
            }

            $document = Vtv::createVideo([
                'video_id' => $videoId,
                'channel_id' => (string) $data['channel_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'state' => 'new',
            ]);

            if (! is_array($document)) {
                throw new UnexpectedValueException('The VTV API did not return the video metadata.');
            }
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            report($exception);
            $message = 'Impossible d’envoyer la vidéo. Veuillez réessayer.';

            if (is_string($videoId) && $videoId !== '') {
                logger()->warning('Video uploaded to MXI without VTV metadata.', ['video_id' => $videoId]);
                $message = "La vidéo a été envoyée ({$videoId}) mais sa fiche n’a pas pu être créée.";
            }

            return back()->withInput()->withErrors(['api' => $message], 'video');
        }

        try {
            $store->refresh();
        } catch (ConnectionException | RequestException | UnexpectedValueException | JsonException $exception) {
            report($exception);

            return back()->with('success', 'La vidéo a été ajoutée. Actualisez les données VTV pour l’afficher.');
        }

        return back()->with('success', 'La vidéo a été ajoutée.');
    }
}
