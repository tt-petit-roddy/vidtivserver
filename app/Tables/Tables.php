<?php

namespace App\Tables;

use App\Http\Controllers\ChannelController;
use App\Services\VtvStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Columns and rows for the VTV tables. */
class Tables
{
    private static function col($key, $label, $type = 'text', $extra = [])
    {
        return ['key' => $key, 'label' => $label, 'type' => $type] + $extra;
    }

    public static function columns(string $table): array
    {
        $id = self::col('id', 'ID.', 'id', ['sort' => true]);
        $date = self::col('created_at', 'Date Création', 'date');
        $status = self::col('status', 'Statut', 'status');

        return [
            'videos' => [
                $id,
                self::col('name', 'Nom de la vidéo', 'link'),
                self::col('channel', 'Chaîne', 'link'),
                $date,
                self::col('views', 'Vues', 'number', ['icon' => 'eye']),
                self::col('likes', "J'aime", 'number', ['icon' => 'thumb-up']),
                self::col('comments', 'Commentaires', 'number', ['icon' => 'message']),
                $status,
            ],
            'channels' => [
                $id,
                self::col('name', 'Nom de la chaîne', 'link'),
                self::col('creator', 'Créateur', 'avatar', ['flag' => 'country']),
                self::col('category', 'Catégorie'),
                $date,
                self::col('videos', 'Vidéos', 'number'),
                $status,
            ],
            'users' => [
                self::col('usercode', 'usercode', 'text', ['sort' => true]),
                self::col('name', 'Nom & Prénom', 'avatar', ['flag' => 'country']),
                $date,
                self::col('channels', 'Chaînes'),
                self::col('videos', 'Vidéos', 'number', ['icon' => 'video']),
                $status,
            ],
        ][$table];
    }

    public static function actions(string $table): array
    {
        return $table === 'users' ? [] : [
            'HOLD' => 'Suspendre', 'ACTIF' => 'Activer', 'BAN' => 'Supprimer', 'STORE' => 'Archiver',
        ];
    }

    public static function rows(string $table)
    {
        $store = app(VtvStore::class);
        $channels = $store->recordsFrom('store_channels')->keyBy(fn ($channel) => (string) $channel['id']);
        $counts = $store->counts();

        if ($table === 'users') {
            return $store->recordsFrom('store_users')->map(function ($user) use ($channels, $counts) {
                $owned = $channels->filter(fn ($channel) => isset($channel['owner']) && (string) $channel['owner'] === (string) $user['id']);

                return [
                    'usercode' => $user['email'] ?? '',
                    'name' => $user['name'] ?? '',
                    'created_at' => $user['created'] ?? null,
                    'channels' => $owned->isNotEmpty() ? 'Oui' : 'Non',
                    'videos' => $owned->sum(fn ($channel) => (int) $counts->get((string) $channel['id'], 0)),
                    'status' => 'Actif',
                ];
            });
        }

        $ownerNames = $table === 'channels'
            ? $store->recordsFrom('store_users')->pluck('name', 'id')
            : collect();
        $records = $table === 'channels' ? $channels->values() : $store->recordsFrom('store_videos');
        $dateKey = $table === 'channels' ? 'created_at' : 'create_at';
        $idKey = $table === 'channels' ? 'id' : 'video_id';

        return $records->sort(function ($a, $b) use ($dateKey, $idKey) {
            $aDate = empty($a[$dateKey]) ? 0 : Carbon::parse($a[$dateKey])->getTimestamp();
            $bDate = empty($b[$dateKey]) ? 0 : Carbon::parse($b[$dateKey])->getTimestamp();

            return ($aDate <=> $bDate) ?: strcmp((string) $a[$idKey], (string) $b[$idKey]);
        })->values()->map(function ($record, $index) use ($table, $channels, $counts, $ownerNames, $dateKey, $idKey) {
            $row = [
                'id' => str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                'source_id' => (string) $record[$idKey],
                'name' => $record['title'] ?? '',
                'created_at' => $record[$dateKey] ?? null,
                'status' => $record['state'] ?? '',
            ];

            if ($table === 'channels') {
                return $row + [
                    'creator' => ($record['owner'] ?? '') === ChannelController::OFFICIAL_OWNER
                        ? 'Officiel'
                        : ($ownerNames->get((string) ($record['owner'] ?? '')) ?: 'N/A'),
                    'category' => $record['category'] ?? '',
                    'videos' => (int) $counts->get((string) $record['id'], 0),
                ];
            }

            $channel = $channels->get((string) ($record['channel_id'] ?? ''));

            return $row + [
                'channel' => $channel['title'] ?? '',
                'description' => $record['description'] ?? '',
                'views' => 0,
                'likes' => 0,
                'comments' => 0,
            ];
        });
    }

    public static function paginate(string $table, Request $request): LengthAwarePaginator
    {
        $columns = self::columns($table);
        $sort = $columns[0]['key'];
        $search = (string) $request->query('search', '');
        $rows = self::rows($table)
            ->filter(fn ($row) => $search === '' || mb_stripos($row['name'], $search) !== false)
            ->sortBy($sort, SORT_REGULAR, $request->query('dir') === 'desc');

        $perPage = max(1, min(100, (int) $request->query('per_page', 8)));
        $pageName = $table.'_page';
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
            'pageName' => $pageName,
        ]);
    }
}
