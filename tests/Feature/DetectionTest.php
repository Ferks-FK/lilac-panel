<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DetectionTest extends TestCase
{
    use RefreshDatabase;

    private Server $one;

    private Server $two;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->one = Server::factory()->create(['name' => 'Versus 1']);
        $this->two = Server::factory()->create(['name' => 'Versus 2']);
    }

    /**
     * @param  array<string, mixed>  $more
     */
    private function event(Server $server, string $player, array $more = []): CheatEvent
    {
        $number = CheatEvent::count();

        return CheatEvent::create([
            'server_id' => $server->id, 'event_id' => "e{$number}", 'player_name' => $player,
            'occurred_at' => now()->subMinutes(1000 - $number), 'action' => 'detected', 'cheat' => 'aimbot', ...$more,
        ]);
    }

    /**
     * @param  list<string>  $players
     */
    private function assertPlayers(array $players, string $address): void
    {
        $this->get($address)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Detections')
            ->where('events.total', count($players))
            ->where('events.rows', fn ($rows) => $rows->pluck('player')->all() === $players));
    }

    public function test_the_newest_come_first_with_all_the_details(): void
    {
        $this->event($this->one, 'Old');
        $player = Player::create(['steam_id' => '76561198000000000', 'name' => 'New']);
        $this->event($this->two, 'New', [
            'player_id' => $player->id, 'ip' => '203.0.113.7', 'map' => 'c1m4_atrium', 'demo_tick' => 60232,
            'match_id' => '710d6837', 'evidence' => ['signs' => ['aim_shake'], 'hits' => 40],
        ]);

        $this->assertPlayers(['New', 'Old'], '/detections');
        $this->get('/detections')->assertInertia(fn (Assert $page) => $page
            ->where('events.rows.0.steam_id', '76561198000000000')
            ->where('events.rows.0.server.name', 'Versus 2')
            ->where('events.rows.0.demo_tick', 60232)
            ->where('events.rows.0.evidence', ['signs' => ['aim_shake'], 'hits' => 40])
            ->where('events.rows.0.ip', '203.0.113.7'));
    }

    public function test_a_server_shows_only_its_own(): void
    {
        $this->event($this->one, 'One');
        $this->event($this->two, 'Two');

        $this->assertPlayers(['One'], "/servers/{$this->one->id}");
        $this->assertPlayers(['One'], "/servers/{$this->one->id}?server={$this->two->id}");
        $this->get("/servers/{$this->one->id}")->assertInertia(fn (Assert $page) => $page->where('server.name', 'Versus 1'));
        $this->get('/servers/999')->assertNotFound();
    }

    public function test_a_player_has_the_history_of_all_servers_and_the_accounts_with_the_same_ip(): void
    {
        $player = fn (int $id, string $name) => Player::create(['steam_id' => "7656119800000000{$id}", 'name' => $name]);
        [$ana, $beto, $caio, $far] = [$player(1, 'Ana'), $player(2, 'Beto'), $player(3, 'Caio'), $player(4, 'Far')];
        $this->event($this->one, 'Ana before', ['player_id' => $ana->id, 'ip' => '203.0.113.1']);
        $this->event($this->two, 'Ana', ['player_id' => $ana->id, 'ip' => '203.0.113.2', 'cheat' => 'bhop']);
        $this->event($this->two, 'Ana', ['player_id' => $ana->id]);
        $this->event($this->one, 'Beto', ['player_id' => $beto->id, 'ip' => '203.0.113.1']);
        $this->event($this->one, 'Beto', ['player_id' => $beto->id, 'ip' => '203.0.113.2']);
        // The ban came from another IP, it still counts.
        $this->event($this->one, 'Caio', ['player_id' => $caio->id, 'ip' => '203.0.113.1']);
        $this->event($this->one, 'Caio', ['player_id' => $caio->id, 'ip' => '203.0.113.9', 'action' => 'banned']);
        $this->event($this->one, 'Far', ['player_id' => $far->id, 'ip' => '203.0.113.9']);
        $this->event($this->one, 'No SteamID', ['ip' => '203.0.113.1']);

        $address = "/detections/player/{$ana->steam_id}";
        $this->assertPlayers(['Ana', 'Ana', 'Ana before'], $address);
        $this->assertPlayers(['Ana', 'Ana', 'Ana before'], "{$address}?search=Beto");
        $this->assertPlayers(['Ana'], "{$address}?cheat=bhop");

        // Every account of the panel sees it, not only the owner.
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->flushSession();
        $name = fn (Player $player, bool $banned) => [...$player->only(['name', 'steam_id']), 'banned' => $banned];
        $this->get($address)->assertInertia(fn (Assert $page) => $page
            ->where('player.name', 'Ana')->has('player.ips', 2)
            ->where('player.ips.0.ip', '203.0.113.2')->where('player.ips.0.others', [$name($beto, false)])
            ->where('player.ips.1.ip', '203.0.113.1')->where('player.ips.1.others', [$name($caio, true), $name($beto, false)]));

        foreach (['76561198000000009', $ana->id, '%27'] as $nobody) {
            $this->get("/detections/player/{$nobody}")->assertNotFound();
        }
    }

    public function test_any_account_writes_the_conclusion_about_a_player(): void
    {
        $this->freezeSecond();
        $player = Player::create(['steam_id' => '76561198000000001', 'name' => 'Ana']);
        $address = "/detections/player/{$player->steam_id}";
        $conclusion = fn (?array $is) => $this->get($address)->assertInertia(fn (Assert $page) => $page->where('player.conclusion', $is));
        $conclusion(null);

        $this->actingAs(User::factory()->create(['role' => Role::Admin, 'name' => 'Bia']))->flushSession();
        foreach ([['verdict' => 'guilty'], ['verdict' => ['confirmed']], ['note' => 'Without a verdict'], ['verdict' => 'confirmed', 'note' => str_repeat('a', 501)], ['verdict' => 'confirmed', 'note' => "\xFF"], ['last_event_id' => null], ['last_event_id' => -1]] as $bad) {
            $this->put($address, ['last_event_id' => 0, ...$bad])->assertSessionHasErrors();
        }
        $conclusion(null);

        // Who and when are never taken from the form.
        $this->from("{$address}?cheat=bhop")
            ->put($address, ['last_event_id' => 0, 'verdict' => 'confirmed', 'note' => 'Saw the demo', 'by' => 'x', 'verdict_by' => 'x', 'name' => 'x', 'steam_id' => 'x'])
            ->assertRedirect("{$address}?cheat=bhop")->assertSessionHasNoErrors();
        $conclusion(['verdict' => 'confirmed', 'note' => 'Saw the demo', 'by' => 'Bia', 'at' => now()->toIso8601String()]);
        $this->assertSame('Ana', $player->refresh()->name);

        $this->put($address, ['last_event_id' => 0, 'verdict' => '', 'note' => ''])->assertSessionHasNoErrors();
        $conclusion(null);
        $this->put('/detections/player/76561198000000009', ['verdict' => 'confirmed'])->assertNotFound();
    }

    public function test_filters(): void
    {
        $this->event($this->one, 'Ana', ['cheat' => 'bhop']);
        $this->event($this->two, 'Beto', ['action' => 'banned']);
        $this->event($this->two, 'Caio', ['action' => 'banned', 'cheat' => 'bhop']);

        $this->assertPlayers(['Caio', 'Beto'], "/detections?server={$this->two->id}");
        $this->assertPlayers(['Caio', 'Ana'], '/detections?cheat=bhop');
        $this->assertPlayers(['Caio'], '/detections?cheat=bhop&action=banned');
        $this->assertPlayers([], "/detections?cheat=bhop&action=banned&server={$this->one->id}");
        $this->get('/detections')->assertInertia(fn (Assert $page) => $page
            ->where('options.cheats', ['aimbot', 'bhop'])
            ->where('options.actions', ['banned', 'detected']));
    }

    public function test_search_by_name_or_steam_id(): void
    {
        $player = Player::create(['steam_id' => '76561198000000001', 'name' => 'Other name now']);
        $this->event($this->one, '100% legit_player!', ['player_id' => $player->id]);
        $this->event($this->one, '1000 legitXplayer');

        $this->assertPlayers(['100% legit_player!'], '/detections?search='.urlencode('100%'));
        $this->assertPlayers(['100% legit_player!'], '/detections?search=t_p');
        $this->assertPlayers(['100% legit_player!'], '/detections?search=R!');
        $this->assertPlayers(['1000 legitXplayer', '100% legit_player!'], '/detections?search=LEGIT');
        $this->assertPlayers(['100% legit_player!'], '/detections?search=76561198000000001');
        $this->assertPlayers(['100% legit_player!'], '/detections?search=STEAM_1:1:19867136');
        $this->assertPlayers([], '/detections?search=STEAM_1:0:19867136');
    }

    public function test_pages_keep_the_filters(): void
    {
        foreach (range(1, 27) as $i) {
            $this->event($this->one, "Player {$i}", ['cheat' => 'bhop']);
        }

        $this->get('/detections?cheat=bhop')->assertInertia(fn (Assert $page) => $page
            ->has('events.rows', 25)->where('events.pages', 2)->where('events.previous', null)
            ->where('events.next', url('/detections?cheat=bhop&page=2')));
        $this->get('/detections?cheat=bhop&page=2')->assertInertia(fn (Assert $page) => $page
            ->where('events.rows.1.player', 'Player 1')->where('events.next', null));
    }

    public function test_a_strange_address_shows_an_empty_list_and_not_an_error(): void
    {
        $this->event($this->one, 'Ana');

        foreach ([
            'search[]=x&cheat[a]=b&server[]=1&action[]=1' => 1, 'page=-1' => 1, 'page[]=2' => 1,
            'search=%FF%FE' => 0, 'server=abc' => 0, 'cheat='.str_repeat('a', 5000) => 0,
            'search='.urlencode("' or 1=1 -- ") => 0, 'server='.urlencode('1 or 1=1 -- ').'&cheat=x' => 0,
            'page=99999999999999999999' => 1, 'page=9223372036854775807' => 1,
        ] as $query => $total) {
            $this->get("/detections?{$query}")->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('events.total', $total));
        }
    }
}
