<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\VtvStore;
use App\Tables\Tables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VtvStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.vtv.url' => 'https://vtv.test']);
        $migration = require database_path('migrations/vtv/2026_12_30_000000_create_vtv_store_tables.php');
        $migration->up();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        $migration = require database_path('migrations/vtv/2026_12_30_000000_create_vtv_store_tables.php');
        $migration->down();
        parent::tearDown();
    }

    private function fakeSnapshot(): void
    {
        Http::fake([
            '*/channel/' => Http::response([
                ['id' => 12, 'title' => 'Later Channel', 'category' => 'News', 'owner' => 'owner-1', 'created_at' => '2026-02-01T00:00:00Z', 'state' => 'Actif'],
                ['id' => 10, 'title' => 'First Channel', 'category' => 'Music', 'owner' => 'owner-1', 'created_at' => '2026-01-01T00:00:00Z', 'state' => 'Hold'],
            ]),
            '*/vtv/' => Http::response([
                ['video_id' => 'video-2', 'channel_id' => '12', 'title' => 'Later Video', 'create_at' => '2026-02-02T00:00:00Z', 'state' => 'Actif'],
                ['video_id' => 'video-1', 'channel_id' => '10', 'title' => 'First Video', 'create_at' => '2026-01-02T00:00:00Z', 'state' => 'Hold'],
            ]),
            '*/users/' => Http::response([
                ['id' => 'owner-1', 'name' => 'Owner One', 'email' => 'owner', 'created' => '2025-01-01T00:00:00Z'],
                ['id' => 'owner-2', 'name' => 'Other User', 'email' => 'other', 'created' => '2025-02-01T00:00:00Z'],
            ]),
            '*/channel/videos' => Http::response(['10' => 3, '12' => 2]),
        ]);
    }

    public function test_refresh_stores_and_displays_all_mapped_rows()
    {
        $this->fakeSnapshot();
        $this->actingAs(User::factory()->create())->from('/')->post(route('vtv.refresh'))->assertRedirect('/');

        $channels = Tables::rows('channels');
        $videos = Tables::rows('videos');
        $users = Tables::rows('users')->keyBy('usercode');

        $this->assertSame('000001', $channels[0]['id']);
        $this->assertSame('First Channel', $channels[0]['name']);
        $this->assertSame(3, $channels[0]['videos']);
        $this->assertSame('Owner One', $channels[0]['creator']);

        DB::connection('vtv_store')->table('store_users')->where('id', 'owner-1')->delete();
        $this->assertSame('N/A', Tables::rows('channels')[0]['creator']);
        $this->fakeSnapshot();
        app(VtvStore::class)->refresh();
        $this->assertSame('000001', $videos[0]['id']);
        $this->assertSame('First Video', $videos[0]['name']);
        $this->assertSame('First Channel', $videos[0]['channel']);
        $this->assertSame(0, $videos[0]['views']);
        $this->assertSame('Oui', $users['owner']['channels']);
        $this->assertSame(5, $users['owner']['videos']);
        $this->assertSame('Non', $users['other']['channels']);
        $this->assertSame(0, $users['other']['videos']);

        $this->get(route('dashboard'))->assertOk()->assertSee('First Channel')->assertSee('Owner One')->assertSee('2 Chaînes')->assertSee('2 Vidéos');
        $this->get(route('allvideo'))->assertOk()->assertSee('First Video')->assertSee('First Channel');
    }

    public function test_video_stream_is_relayed_only_for_signed_in_users_and_stored_videos()
    {
        config(['services.mxi.url' => 'https://mxi.test']);
        DB::connection('vtv_store')->table('store_videos')->insert([
            'id' => 'video-uuid',
            'payload' => json_encode(['video_id' => 'video-uuid', 'title' => 'Clip'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake(['https://mxi.test/video/hls/video-uuid/*' => Http::response('#EXTM3U')]);
        $url = route('videos.stream', ['id' => 'video-uuid', 'file' => 'playlist.m3u8']);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());

        $this->get(route('allvideo'))->assertSee('data-stream="'.$url.'"', false);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/vnd.apple.mpegurl')->assertSee('#EXTM3U');
        $this->get('/videos/video-uuid/hls/segment000.ts')->assertOk()->assertHeader('Content-Type', 'video/mp2t');
        $this->get('/videos/unknown/hls/playlist.m3u8')->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_official_channel_is_created_with_a_fixed_owner()
    {
        Http::fake(['*/channel/new/' => Http::response('42', 200, ['Content-Type' => 'application/json'])]);
        $this->fakeSnapshot();

        $this->actingAs(User::factory()->create())->from('/channels')->post(route('channels.store'), [
            'title' => 'Officielle',
            'category' => 'news',
            'country' => 'CI',
            'owner' => 'someone-else',
            'avatar' => UploadedFile::fake()->createWithContent('logo.png', 'png-bytes'),
        ])->assertRedirect('/channels')->assertSessionHas('success', 'La chaîne a été créée.');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://vtv.test/channel/new/'
            && $request->data() == [
                'title' => 'Officielle',
                'category' => 'news',
                'country' => 'CI',
                'owner' => 'official-channel',
                'avatar' => base64_encode('png-bytes'),
            ]);
    }

    public function test_invalid_channel_is_not_sent_to_the_api()
    {
        Http::fake();
        $this->actingAs(User::factory()->create());

        foreach ([null, UploadedFile::fake()->create('big.png', 96), UploadedFile::fake()->create('logo.bmp', 1)] as $avatar) {
            $this->from('/channels')->post(route('channels.store'), [
                'title' => 'Officielle', 'category' => 'news', 'country' => 'CI', 'avatar' => $avatar,
            ])->assertSessionHasErrorsIn('channel', 'avatar');
        }

        $this->get('/channels')->assertSee('Ajouter Chaîne Officiel')->assertSee('data-open', false);
        Http::assertNothingSent();
    }

    public function test_official_channel_creator_is_labelled()
    {
        DB::connection('vtv_store')->table('store_channels')->insert([
            'id' => '42',
            'payload' => json_encode(['id' => 42, 'owner' => 'official-channel'], JSON_THROW_ON_ERROR),
        ]);

        $this->assertSame('Officiel', Tables::rows('channels')[0]['creator']);
    }

    public function test_dashboard_counts_channels_created_today_and_new_videos()
    {
        $this->travelTo('2026-05-10 12:00:00');
        foreach (['2026-05-10T00:30:00Z', '2026-05-09T23:30:00Z'] as $id => $createdAt) {
            DB::connection('vtv_store')->table('store_channels')->insert([
                'id' => (string) $id,
                'payload' => json_encode(['id' => $id, 'created_at' => $createdAt], JSON_THROW_ON_ERROR),
            ]);
        }
        foreach (['new', 'NEW', 'ACTIVE'] as $id => $state) {
            DB::connection('vtv_store')->table('store_videos')->insert([
                'id' => (string) $id,
                'payload' => json_encode(['video_id' => (string) $id, 'state' => $state], JSON_THROW_ON_ERROR),
            ]);
        }

        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertViewHas('channelsToday', 1)
            ->assertViewHas('videosNew', 2)
            ->assertSee("1 créés aujourd'hui")
            ->assertSee('2 à valider');
    }

    private function storeChannels(array $owners): void
    {
        foreach ($owners as $id => $owner) {
            DB::connection('vtv_store')->table('store_channels')->insert([
                'id' => (string) $id,
                'payload' => json_encode(['id' => $id, 'title' => "Channel {$id}", 'owner' => $owner], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    public function test_video_is_uploaded_then_described()
    {
        config(['services.mxi.url' => 'https://mxi.test']);
        $this->storeChannels([7 => 'official-channel']);
        Http::fake([
            'https://mxi.test/video/up' => Http::response(['video_id' => 'new-video', 'status' => 'success']),
            '*/vtv/up/' => Http::response(['video_id' => 'new-video']),
        ]);
        $this->fakeSnapshot();

        $this->actingAs(User::factory()->create())->from('/videos')->post(route('videos.store'), [
            'channel_id' => '7',
            'title' => 'Clip',
            'description' => 'About',
            'video' => UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'),
        ])->assertRedirect('/videos')->assertSessionHas('success', 'La vidéo a été ajoutée.');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://mxi.test/video/up'
            && $request->hasHeader('u-user-id', 'official-channel')
            && $request->hasHeader('x-device-id', 'web-management-portail')
            && strlen($request->header('Authorization')[0]) === strlen('Bearer ') + 36);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://vtv.test/vtv/up/'
            && $request->data() == [
                'video_id' => 'new-video',
                'channel_id' => '7',
                'title' => 'Clip',
                'description' => 'About',
                'state' => 'new',
            ]);
    }

    public function test_video_for_a_non_official_channel_is_not_uploaded()
    {
        $this->storeChannels([7 => 'official-channel', 8 => 'someone']);
        Http::fake();

        $this->actingAs(User::factory()->create())->from('/videos')->post(route('videos.store'), [
            'channel_id' => '8',
            'video' => UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'),
        ])->assertSessionHasErrorsIn('video', ['channel_id', 'title', 'description']);

        $this->get('/videos')->assertSee('Channel 7</option>', false)->assertDontSee('Channel 8</option>', false);
        Http::assertNothingSent();
    }

    public function test_failed_metadata_reports_the_uploaded_video_id()
    {
        config(['services.mxi.url' => 'https://mxi.test']);
        $this->storeChannels([7 => 'official-channel']);
        Http::fake([
            'https://mxi.test/video/up' => Http::response(['video_id' => 'orphan-video']),
            '*/vtv/up/' => Http::response(null, 500),
        ]);

        $this->actingAs(User::factory()->create())->from('/videos')->post(route('videos.store'), [
            'channel_id' => '7',
            'title' => 'Clip',
            'description' => 'About',
            'video' => UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'),
        ])->assertSessionHasErrorsIn('video', 'api');

        $this->assertStringContainsString('orphan-video', session('errors')->video->first('api'));
    }

    private function storeVideo(): void
    {
        DB::connection('vtv_store')->table('store_videos')->insert([
            'id' => 'video-uuid',
            'payload' => json_encode(['video_id' => 'video-uuid', 'title' => 'Old', 'description' => 'Before', 'state' => 'new'], JSON_THROW_ON_ERROR),
        ]);
    }

    public function test_video_revision_updates_remote_then_local_copy()
    {
        $this->storeVideo();
        Http::fake(['*/vtv/rev/video-uuid' => Http::response(['title' => 'New title', 'description' => 'After'])]);

        $this->actingAs(User::factory()->create())->from('/videos')
            ->put(route('videos.update', ['id' => 'video-uuid']), ['revise_title' => 'New title', 'revise_description' => 'After'])
            ->assertRedirect('/videos')->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => $request->data() == ['title' => 'New title', 'description' => 'After']);
        $record = app(VtvStore::class)->recordsFrom('store_videos')->first();
        $this->assertSame(['New title', 'After', 'new'], [$record['title'], $record['description'], $record['state']]);
    }

    public function test_failed_video_revision_keeps_the_local_copy_and_the_input()
    {
        $this->storeVideo();
        Http::fake(['*/vtv/rev/video-uuid' => Http::response(null, 500)]);

        $this->actingAs(User::factory()->create())->from('/videos')
            ->put(route('videos.update', ['id' => 'video-uuid']), ['revise_id' => 'video-uuid', 'revise_title' => 'New title', 'revise_description' => 'After'])
            ->assertSessionHasErrorsIn('revise', 'api')->assertSessionHasInput('revise_title', 'New title');

        $this->assertSame('Old', app(VtvStore::class)->recordsFrom('store_videos')->first()['title']);
        $this->get('/videos')->assertSee('action="'.route('videos.update', ['id' => 'video-uuid']).'"', false);
    }

    public function test_failed_refresh_leaves_the_previous_snapshot_intact()
    {
        DB::connection('vtv_store')->table('store_channels')->insert([
            'id' => '7',
            'payload' => json_encode(['id' => 7, 'title' => 'Existing'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake([
            '*/channel/' => Http::response([]),
            '*/vtv/' => Http::response(null, 500),
        ]);

        $this->actingAs(User::factory()->create())->from('/')->post(route('vtv.refresh'))
            ->assertRedirect('/')->assertSessionHasErrors('vtv');

        $this->assertSame('Existing', app(VtvStore::class)->recordsFrom('store_channels')->first()['title']);
    }

    public function test_state_action_uses_the_source_identifier_and_updates_the_store()
    {
        DB::connection('vtv_store')->table('store_videos')->insert([
            'id' => 'video-uuid',
            'payload' => json_encode(['video_id' => 'video-uuid', 'title' => 'Video', 'state' => 'Actif'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake(['*/vtv/state/video-uuid/BAN' => Http::response('"BAN"', 200, ['Content-Type' => 'application/json'])]);

        $this->actingAs(User::factory()->create())->from('/allvideo')
            ->patch(route('table.action', ['table' => 'videos', 'id' => 'video-uuid']), ['action' => 'BAN'])
            ->assertRedirect('/allvideo')->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://vtv.test/vtv/state/video-uuid/BAN');
        $this->assertSame('BAN', app(VtvStore::class)->recordsFrom('store_videos')->first()['state']);
    }

    public function test_channel_activation_updates_the_local_state()
    {
        DB::connection('vtv_store')->table('store_channels')->insert([
            'id' => '42',
            'payload' => json_encode(['id' => 42, 'state' => 'HOLD'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake(['*/channel/state/42/ACTIF' => Http::response('"ACTIF"', 200, ['Content-Type' => 'application/json'])]);

        $this->actingAs(User::factory()->create())->from('/')
            ->patch(route('table.action', ['table' => 'channels', 'id' => '42']), ['action' => 'ACTIF'])
            ->assertSessionHas('success');

        $this->assertSame('ACTIF', app(VtvStore::class)->recordsFrom('store_channels')->first()['state']);
    }

    public function test_malformed_snapshot_does_not_replace_existing_data()
    {
        DB::connection('vtv_store')->table('store_channels')->insert([
            'id' => '7',
            'payload' => json_encode(['id' => 7, 'title' => 'Existing'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake(['*/channel/' => Http::response([['id' => 1, 'created_at' => 'not-a-date']])]);

        $this->actingAs(User::factory()->create())->from('/')->post(route('vtv.refresh'))
            ->assertRedirect('/')->assertSessionHasErrors('vtv');

        $this->assertSame('Existing', app(VtvStore::class)->recordsFrom('store_channels')->first()['title']);
    }

    public function test_failed_state_action_leaves_the_local_state_unchanged()
    {
        DB::connection('vtv_store')->table('store_channels')->insert([
            'id' => '42',
            'payload' => json_encode(['id' => 42, 'state' => 'Actif'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake(['*/channel/state/42/HOLD' => Http::response(null, 500)]);

        $this->actingAs(User::factory()->create())->from('/')
            ->patch(route('table.action', ['table' => 'channels', 'id' => '42']), ['action' => 'HOLD'])
            ->assertRedirect('/')->assertSessionHasErrors('vtv');

        $this->assertSame('Actif', app(VtvStore::class)->recordsFrom('store_channels')->first()['state']);
    }

    public function test_connection_failure_is_reported_without_replacing_the_snapshot()
    {
        DB::connection('vtv_store')->table('store_channels')->insert([
            'id' => '7',
            'payload' => json_encode(['id' => 7, 'title' => 'Existing'], JSON_THROW_ON_ERROR),
        ]);
        Http::fake(function () {
            throw new ConnectionException('Connection failed');
        });

        $this->actingAs(User::factory()->create())->from('/')->post(route('vtv.refresh'))
            ->assertRedirect('/')->assertSessionHasErrors('vtv');

        $this->assertSame('Existing', app(VtvStore::class)->recordsFrom('store_channels')->first()['title']);
    }
}
