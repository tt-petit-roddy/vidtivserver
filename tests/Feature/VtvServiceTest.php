<?php

namespace Tests\Feature;

use App\Services\Vtv;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class VtvServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.vtv.url' => 'https://vtv.test']);
    }

    public function test_new_shortcuts_send_requests_to_the_matching_api_routes()
    {
        Http::fake(['*' => Http::response(['ok' => true])]);

        $this->assertSame(['ok' => true], Vtv::status());
        Vtv::channelsByIds([10, 11]);
        Vtv::channelState('10');
        Vtv::setChannelState('10', 'active');
        Vtv::videoState('video-1');
        Vtv::reviseVideo('video-1', ['title' => 'Title', 'description' => 'Description']);
        Vtv::videosCreatedSince('2026-12-29T12:00:00Z');
        Vtv::users();
        Vtv::usersPage(20, 10);

        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://vtv.test/');
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://vtv.test/channel/10,11');
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://vtv.test/channel/state/10');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->url() === 'https://vtv.test/channel/state/10/active');
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://vtv.test/vtv/state/video-1');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://vtv.test/vtv/rev/video-1'
            && $request->data() === ['title' => 'Title', 'description' => 'Description']);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://vtv.test/vtv/upward/?')
            && $request['created_at'] === '2026-12-29T12:00:00Z');
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === 'https://vtv.test/users/');
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && str_starts_with($request->url(), 'https://vtv.test/users/2/?')
            && $request['start_row'] == 20
            && $request['number_of_results'] == 10);
        Http::assertSentCount(9);
    }

    public function test_channel_filters_use_repeated_query_parameters()
    {
        Http::fake(['*' => Http::response(['ok' => true])]);

        Vtv::videosOfChannels(['10', 'channel & 11']);

        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://vtv.test/vtv/channel?channel=10&channel=channel+%26+11');
    }

    public function test_path_values_are_encoded_and_api_errors_are_thrown()
    {
        Http::fake(['*' => Http::response(['detail' => 'Not found'], 404)]);

        try {
            Vtv::reviseVideo('video?#', ['title' => 'Title', 'description' => 'Description']);
            $this->fail('Expected an HTTP request exception.');
        } catch (RequestException $exception) {
            $this->assertSame(404, $exception->response->status());
            Http::assertSent(fn (Request $request) => $request->url() === 'https://vtv.test/vtv/rev/video%3F%23');
        }
    }

    public function test_channel_lookup_requires_at_least_one_id()
    {
        $this->expectException(InvalidArgumentException::class);

        Vtv::channelsByIds([]);
    }
}
