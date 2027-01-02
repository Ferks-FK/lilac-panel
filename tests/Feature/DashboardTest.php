<?php

namespace Tests\Feature;

use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Server $server;

    private int $events = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->server = Server::factory()->create(['name' => 'Versus 1']);
    }

    private function event(?Player $player, string $action, string $cheat, int $hoursAgo): void
    {
        CheatEvent::create([
            'server_id' => $this->server->id,
            'player_id' => $player?->id,
            'player_name' => $player?->name,
            'event_id' => (string) ++$this->events,
            'occurred_at' => now()->subHours($hoursAgo),
            'action' => $action,
            'cheat' => $cheat,
        ]);
    }

    private function player(string $name): Player
    {
        return Player::create(['steam_id' => '765611980000000'.str_pad((string) Player::count(), 2, '0', STR_PAD_LEFT), 'name' => $name]);
    }

    public function test_it_works_with_nothing_yet(): void
    {
        $this->server->delete();

        $this->actingAs(User::factory()->create())->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('summary.detections', ['total' => 0, 'today' => 0])
            ->has('latest', 0)->has('review', 0)->has('servers', 0));
    }

    public function test_the_numbers_and_the_latest_events(): void
    {
        $ana = $this->player('Ana');
        $this->event($ana, 'detected', 'aimbot', 30);
        $this->event($ana, 'detected', 'aimbot', 2);
        $this->event($ana, 'banned', 'aimbot', 1);
        $this->event(null, 'kicked', 'convar', 3);

        $this->actingAs(User::factory()->create())->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('summary', [
                'detections' => ['total' => 2, 'today' => 1],
                'bans' => ['total' => 1, 'today' => 1],
                'players' => ['total' => 1, 'today' => 1],
            ])
            ->where('servers.0.today', 3)
            ->missing('servers.0.token_hash')
            ->has('latest', 4)
            ->where('latest.0.action', 'banned')
            ->where('latest.0.server.name', 'Versus 1')
            ->where('latest.2.player', null)
            ->where('latest.3.player', 'Ana'));
    }

    public function test_who_was_detected_and_not_banned_after_it_is_to_review(): void
    {
        $banned = $this->player('Banned');
        $this->event($banned, 'detected', 'aimbot', 5);
        $this->event($banned, 'banned', 'aimbot', 4);

        $back = $this->player('Back after a short ban');
        $this->event($back, 'detected', 'macro', 50);
        $this->event($back, 'banned', 'macro', 49);
        $this->event($back, 'detected', 'macro', 3);

        $two = $this->player('Two cheats');
        $this->event($two, 'signs', 'aimbot', 6);
        $this->event($two, 'detected', 'speedhack', 7);

        $this->event($this->player('Old'), 'detected', 'aimbot', 24 * 8);
        $this->event($this->player('Kicked'), 'kicked', 'convar', 1);
        $this->event(null, 'detected', 'aimbot', 1);

        $this->actingAs(User::factory()->create())->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('review', 2)
            ->where('review.0.player', 'Two cheats')
            ->where('review.0.times', 2)
            ->where('review.0.cheats', fn ($cheats) => collect($cheats)->sort()->values()->all() === ['aimbot', 'speedhack'])
            ->where('review.1.player', 'Back after a short ban')
            ->where('review.1.times', 1)
            ->where('review.1.last_at', now()->subHours(3)->toIso8601String()));
    }

    public function test_a_conclusion_takes_the_player_out_until_something_new_arrives(): void
    {
        $this->actingAs(User::factory()->create());
        $ana = $this->player('Ana');
        $times = fn (int ...$times) => $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('review', fn ($rows) => $rows->pluck('times')->all() === $times));
        $this->event($ana, 'detected', 'aimbot', 5);
        $this->event($ana, 'detected', 'aimbot', 4);
        $times(2);

        $seen = CheatEvent::max('id');
        $this->put("/detections/player/{$ana->steam_id}", ['verdict' => 'false_positive', 'last_event_id' => $seen]);
        $times();

        // It happened before the conclusion, but the server could only send it now.
        $this->travel(1)->minutes();
        $this->event($ana, 'detected', 'aimbot', 3);
        $times(1);

        // It came after the page was opened, so nobody saw it yet.
        $this->put("/detections/player/{$ana->steam_id}", ['verdict' => 'false_positive', 'last_event_id' => $seen]);
        $times(1);

        $this->put("/detections/player/{$ana->steam_id}", ['verdict' => null, 'last_event_id' => $seen]);
        $times(3);
    }
}
