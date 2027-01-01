<?php

namespace Tests\Feature;

use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    private Server $server;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = Server::factory()->create();
        $this->token = $this->server->newToken();
    }

    /** The example of docs/panel-api.md, as the game server sends it. */
    private function send(array $changes = [], ?string $token = null): TestResponse
    {
        $event = json_decode(<<<'JSON'
            {
              "id": "9f2c4e71a05b83d6e1740c2b",
              "time": 1798760380,
              "action": "banned",
              "cheat": "aimbot",
              "detection": 5,
              "ban_minutes": 0,
              "player": { "steamid": "76561198000000000", "name": "Player", "ip": "203.0.113.7" },
              "connection": { "ping": 62, "jitter": 1.4, "loss_in": 0.0, "loss_out": 0.1, "choke_in": 0.0, "choke_out": 0.0 },
              "game": "left4dead2",
              "map": "c1m4_atrium",
              "match_id": "710d6837",
              "demo_tick": 60232,
              "lilac": "1.10.0",
              "evidence": { "signs": ["aim_shake"], "hits": 40, "bullets": 55 }
            }
            JSON, true);

        return $this->withToken($token ?? $this->token)->postJson('/api/v1/events', [...$event, ...$changes]);
    }

    public function test_it_saves_the_event_of_the_document(): void
    {
        $this->send()->assertCreated()->assertExactJson(['id' => '9f2c4e71a05b83d6e1740c2b']);

        $event = CheatEvent::sole();
        $this->assertSame('2026-12-31 23:39:40', $event->occurred_at->utc()->format('Y-m-d H:i:s'));
        $this->assertEquals([
            'server_id' => $this->server->id, 'player_id' => Player::sole()->id, 'action' => 'banned', 'cheat' => 'aimbot',
            'detection' => 5, 'ban_minutes' => 0, 'player_name' => 'Player', 'ip' => '203.0.113.7', 'game' => 'left4dead2',
            'map' => 'c1m4_atrium', 'match_id' => '710d6837', 'demo_tick' => 60232, 'lilac' => '1.10.0',
        ], $event->only([
            'server_id', 'player_id', 'action', 'cheat', 'detection', 'ban_minutes', 'player_name', 'ip', 'game',
            'map', 'match_id', 'demo_tick', 'lilac',
        ]));
        $this->assertEquals(['signs' => ['aim_shake'], 'hits' => 40, 'bullets' => 55], $event->evidence);
        $this->assertEquals(62, $event->connection['ping']);
        $this->assertSame(['76561198000000000', 'Player'], [Player::sole()->steam_id, Player::sole()->name]);
        $this->assertNotNull($this->server->refresh()->last_seen_at);
    }

    public function test_the_same_event_sent_again_is_saved_once(): void
    {
        $this->send()->assertCreated();
        $this->send()->assertOk();
        $this->assertDatabaseCount('cheat_events', 1);

        // Another server can use the same id.
        $this->send(token: Server::factory()->create()->newToken())->assertCreated();
        $this->assertDatabaseCount('cheat_events', 2);
        $this->assertDatabaseCount('players', 1);
    }

    public function test_only_five_fields_are_needed(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/events', [
            'id' => 'a', 'time' => 1798760380, 'action' => 'detected', 'cheat' => 'bhop', 'player' => ['steamid' => null],
        ])->assertCreated();

        $this->assertNull(CheatEvent::sole()->player_id);
        $this->assertDatabaseCount('players', 0);

        foreach (['id', 'time', 'action', 'cheat', 'player'] as $field) {
            $this->send([$field => null])->assertUnprocessable()->assertJsonValidationErrorFor($field);
        }
    }

    public function test_it_accepts_what_a_newer_plugin_sends(): void
    {
        $evidence = ['name' => "  ' \"; <b>си 百合 😀 ", 'value' => '', 'list' => [[1, 2.5], null]];

        $this->send(['action' => 'muted', 'cheat' => 'new_cheat', 'new_field' => 1, 'evidence' => $evidence])->assertCreated();

        $this->assertEquals($evidence, CheatEvent::sole()->evidence);
        $this->assertSame('new_cheat', CheatEvent::sole()->cheat);
    }

    public function test_a_player_keeps_one_row_with_the_last_name(): void
    {
        $player = ['steamid' => '76561198000000000', 'ip' => null];

        $this->send()->assertCreated();
        $this->send(['id' => 'b', 'player' => [...$player, 'name' => 'New name']])->assertCreated();
        $this->send(['id' => 'c', 'player' => $player])->assertCreated();

        $this->assertSame('New name', Player::sole()->name);
        $this->assertSame(['Player', 'New name', null], CheatEvent::orderBy('id')->pluck('player_name')->all());
    }

    public function test_it_accepts_steam_accounts_above_the_7656119_range(): void
    {
        $this->send(['player' => ['steamid' => '76561200000000001']])->assertCreated();

        $this->assertSame('76561200000000001', Player::sole()->steam_id);
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->send(['player' => ['steamid' => 'STEAM_1:0:1']])->assertUnprocessable();
        $this->send(['player' => 'x'])->assertUnprocessable();
        $this->send(['demo_tick' => -1])->assertUnprocessable();
        $this->send(['time' => 'now'])->assertUnprocessable();
        $this->send(['evidence' => ['x' => str_repeat('a', 17000)]])->assertUnprocessable();
        $this->withToken($this->token)->call('POST', '/api/v1/events', content: '{broken', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => "Bearer {$this->token}",
        ])->assertUnprocessable();

        $this->assertDatabaseCount('cheat_events', 0);
        $this->assertDatabaseCount('players', 0);
    }

    public function test_it_needs_a_token(): void
    {
        $this->send(token: 'lilac_wrong')->assertUnauthorized();
        $this->flushHeaders()->postJson('/api/v1/events')->assertUnauthorized();
        $this->getJson('/api/v1/ping')->assertUnauthorized();

        $this->assertDatabaseCount('cheat_events', 0);
    }
}
