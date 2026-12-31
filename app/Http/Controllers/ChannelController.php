<?php

namespace App\Http\Controllers;

use App\Services\Vtv;
use App\Services\VtvStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use JsonException;
use UnexpectedValueException;

class ChannelController extends Controller
{
    public const OFFICIAL_OWNER = 'official-channel';

    /** Code => label list from resources/data ("category" or "country"). */
    public static function options(string $name): array
    {
        return json_decode(file_get_contents(resource_path("data/{$name}_fr.json")), true, 512, JSON_THROW_ON_ERROR);
    }

    public function store(Request $request, VtvStore $store)
    {
        $data = $request->validateWithBag('channel', [
            'title' => ['required', 'string', 'max:20'],
            'category' => ['required', Rule::in(array_keys(self::options('category')))],
            'country' => ['required', Rule::in(array_keys(self::options('country')))],
            'avatar' => ['required', 'file', 'mimes:png,jpg,jpeg,gif', 'max:95'],
        ], [
            'title.required' => 'Le nom de la chaîne est obligatoire.',
            'title.max' => 'Le nom de la chaîne est limité à 20 caractères.',
            'category.*' => 'Choisissez une catégorie.',
            'country.*' => 'Choisissez un pays.',
            'avatar.required' => 'L’avatar est obligatoire.',
            'avatar.mimes' => 'L’avatar doit être une image PNG, JPEG, JPG ou GIF.',
            'avatar.max' => 'L’avatar ne doit pas dépasser 95 Ko.',
            'avatar.*' => 'L’envoi de l’avatar a échoué (95 Ko maximum).',
        ]);

        $data['avatar'] = base64_encode($request->file('avatar')->get());
        // The owner is fixed here: a hidden form field can be altered by the client.
        $data['owner'] = self::OFFICIAL_OWNER;

        try {
            if (! is_int(Vtv::createChannel($data))) {
                throw new UnexpectedValueException('The VTV API did not return a channel ID.');
            }
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            report($exception);

            return back()->withInput()->withErrors(['api' => 'Impossible de créer la chaîne. Veuillez réessayer.'], 'channel');
        }

        try {
            $store->refresh();
        } catch (ConnectionException | RequestException | UnexpectedValueException | JsonException $exception) {
            report($exception);

            return back()->with('success', 'La chaîne a été créée. Actualisez les données VTV pour l’afficher.');
        }

        return back()->with('success', 'La chaîne a été créée.');
    }
}
