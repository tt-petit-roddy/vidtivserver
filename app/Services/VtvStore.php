<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

class VtvStore
{
    public function refresh(): void
    {
        $channels = $this->records(Vtv::channels(), 'id', 'channels');
        $videos = $this->records(Vtv::videos(), 'video_id', 'videos');
        $users = $this->records(Vtv::users(), 'id', 'users');
        $counts = Vtv::videoCounts();

        if (! is_array($counts)) {
            throw new UnexpectedValueException('Invalid video counts returned by the VTV API.');
        }

        $countRows = [];
        foreach ($counts as $id => $count) {
            if ((string) $id === '' || ! is_int($count) || $count < 0) {
                throw new UnexpectedValueException('Invalid video count returned by the VTV API.');
            }
            $countRows[] = ['channel_id' => (string) $id, 'count' => $count];
        }

        DB::connection('vtv_store')->transaction(function () use ($channels, $videos, $users, $countRows) {
            foreach (['store_channels' => $channels, 'store_videos' => $videos, 'store_users' => $users, 'channel_videos' => $countRows] as $table => $rows) {
                $query = DB::connection('vtv_store')->table($table);
                $query->delete();
                foreach (array_chunk($rows, 200) as $chunk) {
                    $query->insert($chunk);
                }
            }
        });
    }

    private function records($records, string $key, string $label): array
    {
        if (! is_array($records) || array_values($records) !== $records) {
            throw new UnexpectedValueException("Invalid {$label} returned by the VTV API.");
        }

        $rows = [];
        $ids = [];
        $fields = [
            'channels' => ['title', 'category', 'owner', 'state'],
            'videos' => ['title', 'channel_id', 'state'],
            'users' => ['username', 'name'],
        ][$label];
        $dateField = ['channels' => 'created_at', 'videos' => 'create_at', 'users' => 'created'][$label];
        foreach ($records as $record) {
            if (! is_array($record) || ! isset($record[$key]) || (! is_string($record[$key]) && ! is_int($record[$key])) || (string) $record[$key] === '' || isset($ids[(string) $record[$key]])) {
                throw new UnexpectedValueException("Invalid {$label} record returned by the VTV API.");
            }
            $ids[(string) $record[$key]] = true;
            foreach ($fields as $field) {
                if (isset($record[$field]) && ! is_string($record[$field]) && ! is_int($record[$field])) {
                    throw new UnexpectedValueException("Invalid {$label} record returned by the VTV API.");
                }
            }
            if (isset($record[$dateField]) && $record[$dateField] !== '') {
                if (! is_string($record[$dateField])) {
                    throw new UnexpectedValueException("Invalid {$label} date returned by the VTV API.");
                }
                try {
                    Carbon::parse($record[$dateField]);
                } catch (InvalidFormatException $exception) {
                    throw new UnexpectedValueException("Invalid {$label} date returned by the VTV API.", 0, $exception);
                }
            }
            $rows[] = ['id' => (string) $record[$key], 'payload' => json_encode($record, JSON_THROW_ON_ERROR)];
        }

        return $rows;
    }

    public function recordsFrom(string $table)
    {
        return DB::connection('vtv_store')->table($table)->get()->map(
            fn ($row) => json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function counts()
    {
        return DB::connection('vtv_store')->table('channel_videos')->pluck('count', 'channel_id');
    }

    /** Updates the remote video first; the local copy changes only if that succeeds. */
    public function reviseVideo(string $id, string $title, string $description): void
    {
        $query = DB::connection('vtv_store')->table('store_videos');
        $payload = $query->where('id', $id)->value('payload');
        abort_if($payload === null, 404);

        $document = Vtv::reviseVideo($id, ['title' => $title, 'description' => $description]);

        if (! is_array($document) || ! isset($document['title'], $document['description'])) {
            throw new UnexpectedValueException('The VTV API did not return the revised video.');
        }

        $record = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        $record['title'] = $document['title'];
        $record['description'] = $document['description'];
        $query->where('id', $id)->update(['payload' => json_encode($record, JSON_THROW_ON_ERROR)]);
    }

    public function setState(string $table, string $id, string $state): void
    {
        $storeTable = $table === 'channels' ? 'store_channels' : 'store_videos';
        $query = DB::connection('vtv_store')->table($storeTable);
        $payload = $query->where('id', $id)->value('payload');
        abort_if($payload === null, 404);

        $result = $table === 'channels'
            ? Vtv::setChannelState($id, $state)
            : Vtv::setVideoState($id, $state);

        // The API truncates channel states to 5 characters.
        if ($result !== ($table === 'channels' ? substr($state, 0, 5) : $state)) {
            throw new UnexpectedValueException('The VTV API returned an unexpected state.');
        }

        $record = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        $record['state'] = $result;
        $query->where('id', $id)->update(['payload' => json_encode($record, JSON_THROW_ON_ERROR)]);
    }
}
