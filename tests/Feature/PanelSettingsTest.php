<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\CheatEvent;
use App\Models\PanelSettings;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PanelSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const STYLE = ['banned' => '#AA0011', 'kicked' => '#00bb22', 'detected' => '#0033cc', 'hide' => ['address', 'match_id']];

    private Server $server;

    protected function setUp(): void
    {
        parent::setUp();
        $this->server = Server::factory()->create(['name' => 'Versus 1']);
        $this->actingAs(User::factory()->create());
    }

    /** Through the API, like a game server. */
    private function send(string $cheat, string $action, array $changes = []): void
    {
        $this->withToken($this->server->newToken())->postJson('/api/v1/events', [
            'id' => "{$cheat} {$action}", 'time' => now()->getTimestamp(), 'action' => $action, 'cheat' => $cheat,
            'player' => ['steamid' => '76561198000000000', 'name' => '@everyone [x](http://evil)', 'ip' => '203.0.113.7'],
            'map' => 'c1m4_atrium', 'match_id' => '710d6837', 'demo_tick' => 60232, ...$changes,
        ])->assertSuccessful();
    }

    public function test_only_the_owner_changes_the_panel_for_everyone(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        $this->put('/settings/demos', ['demo_url' => 'https://x.example/{match}'])->assertForbidden();
        $this->put('/settings/discord', self::STYLE)->assertForbidden();
        $this->put('/settings/keep', ['keep_ip_days' => 30, 'keep_event_days' => 90])->assertForbidden();
        $this->get('/settings')->assertInertia(fn (Assert $page) => $page->where('panel', null));
        $this->assertDatabaseCount('panel_settings', 0);
    }

    public function test_the_address_of_the_demos(): void
    {
        foreach (['javascript:alert(1)//{match}', 'https://{match}.example.com/', 'https://x.example/demos', 'https://x.example?{match}', "https://x.example/{match}\nx", ['a']] as $bad) {
            $this->put('/settings/demos', ['demo_url' => $bad])->assertSessionHasErrors('demo_url');
        }

        $url = 'https://x.example/demos?match={match}';
        $this->put('/settings/demos', ['demo_url' => $url])->assertSessionHasNoErrors();
        $this->get('/detections')->assertInertia(fn (Assert $page) => $page->where('demo_url', $url));
        $this->assertSame('https://x.example/demos?match=a%2F..%26b', PanelSettings::current()->demo('a/..&b'));

        $this->put('/settings/demos', ['demo_url' => ''])->assertSessionHasNoErrors();
        $this->assertNull(PanelSettings::current()->demo('a'));
    }

    public function test_the_servers_get_the_look_of_the_discord_message(): void
    {
        $ping = fn () => $this->withToken($this->server->newToken())->getJson('/api/v1/ping')->assertOk();

        // Nothing chosen: the plugin keeps its own look.
        $ping()->assertExactJson(['server' => 'Versus 1', 'discord' => null]);
        $this->get('/settings')->assertInertia(fn (Assert $page) => $page->where('panel.discord_style', PanelSettings::DISCORD_STYLE));

        foreach ([['banned' => null], ['banned' => 'red'], ['banned' => '#fff'], ['kicked' => '#ffffff;x'], ['detected' => ['#ffffff']], ['hide' => null], ['hide' => 'map'], ['hide' => ['player']], ['hide' => ['map', 'map']], ['hide' => ['x' => 'map']]] as $bad) {
            $this->put('/settings/discord', [...self::STYLE, ...$bad])->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('panel_settings', 0);

        $this->put('/settings/discord', [...self::STYLE, 'x' => 'y'])->assertSessionHasNoErrors();
        $ping()->assertExactJson(['server' => 'Versus 1', 'discord' => self::STYLE]);
        $this->get('/settings')->assertInertia(fn (Assert $page) => $page->where('panel.discord_style', self::STYLE));
    }

    public function test_old_data_goes_away_but_not_the_bans(): void
    {
        foreach (['Ana' => ['detected', 100], 'Bia' => ['banned', 100], 'Caio' => ['detected', 40], 'Davi' => ['detected', 1]] as $name => [$action, $days]) {
            $this->travelTo(now()->subDays($days), fn () => CheatEvent::create([
                'server_id' => $this->server->id, 'event_id' => $name, 'player_name' => $name, 'ip' => '203.0.113.7', 'cheat' => 'aimbot', 'action' => $action, 'occurred_at' => now(),
                'player_id' => Player::create(['steam_id' => '765611980000000'.ord($name[0]), 'name' => $name])->id,
            ]));
        }

        foreach ([['keep_ip_days' => 1, 'keep_event_days' => null], ['keep_ip_days' => 30], ['keep_ip_days' => 30, 'keep_event_days' => -90]] as $bad) {
            $this->put('/settings/keep', $bad)->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('cheat_events', 4);

        $this->put('/settings/keep', ['keep_ip_days' => 30, 'keep_event_days' => null])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('cheat_events', 4);
        $this->assertSame(['Davi'], CheatEvent::whereNotNull('ip')->pluck('player_name')->all());

        $this->put('/settings/keep', ['keep_ip_days' => 30, 'keep_event_days' => 90])->assertSessionHasNoErrors();
        $this->assertSame(['Bia', 'Caio', 'Davi'], CheatEvent::orderBy('id')->pluck('player_name')->all());
        $this->assertSame(['Bia', 'Caio', 'Davi'], Player::orderBy('id')->pluck('name')->all());

        // Later it happens by itself, when somebody opens the panel or a server sends something.
        Player::firstWhere('name', 'Caio')->update(['verdict' => 'confirmed']);
        $this->travel(60)->days();
        $this->get('/');
        $this->assertSame(['Bia', 'Davi'], CheatEvent::orderBy('id')->pluck('player_name')->all());
        $this->assertSame(['Bia', 'Caio', 'Davi'], Player::orderBy('id')->pluck('name')->all());
        $this->travel(60)->days();
        $this->send('aimbot', 'detected');
        $this->assertSame(['Bia', '@everyone [x](http://evil)'], CheatEvent::orderBy('id')->pluck('player_name')->all());
    }

    public function test_the_rule_of_the_review_is_of_each_account(): void
    {
        foreach ([['Ana', 1, 2], ['Bia', 1, 1], ['Caio', 20, 2]] as [$name, $days, $times]) {
            foreach (range(1, $times) as $i) {
                CheatEvent::create([
                    'server_id' => $this->server->id, 'event_id' => "{$name} {$i}", 'player_name' => $name, 'cheat' => 'aimbot', 'action' => 'detected', 'occurred_at' => now()->subDays($days),
                    'player_id' => Player::firstOrCreate(['name' => $name], ['steam_id' => '765611980000000'.ord($name[0])])->id,
                ]);
            }
        }
        $names = fn (array $names) => fn (Assert $page) => $page->where('review', fn ($rows) => $rows->pluck('player')->sort()->values()->all() === $names);

        $this->get('/')->assertInertia($names(['Ana', 'Bia']));
        $this->put('/settings/review', ['review_days' => 30, 'review_min' => 2])->assertSessionHasNoErrors();
        $this->get('/')->assertInertia($names(['Ana', 'Caio']));
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('review_rule', ['days' => 30, 'min' => 2]));

        foreach ([['review_days' => 30], ['review_days' => 0, 'review_min' => 1], ['review_days' => 7, 'review_min' => 'x']] as $bad) {
            $this->put('/settings/review', $bad)->assertSessionHasErrors();
        }
        $this->flushSession();
        $this->actingAs(User::factory()->create())->get('/')->assertInertia($names(['Ana', 'Bia']));
    }
}
