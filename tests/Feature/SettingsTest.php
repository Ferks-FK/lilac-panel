<?php

namespace Tests\Feature;

use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private Server $server;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->server = Server::factory()->create();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function event(string $player, string $cheat, string $action = 'detected', int $hoursAgo = 2): void
    {
        $steam = '76561198'.str_pad((string) crc32($player), 9, '0', STR_PAD_LEFT);

        CheatEvent::create([
            'server_id' => $this->server->id, 'event_id' => "{$player} {$cheat} {$action}", 'player_name' => $player,
            'player_id' => Player::firstOrCreate(['steam_id' => substr($steam, 0, 17)], ['name' => $player])->id,
            'occurred_at' => now()->subHours($hoursAgo), 'action' => $action, 'cheat' => $cheat,
        ]);
    }

    public function test_what_is_off_leaves_the_pages_of_this_account_only(): void
    {
        $this->event('Ana', 'aimbot');
        $this->event('Bia', 'convar');
        $this->event('Bia', 'convar', 'banned');

        $this->put('/settings', ['hidden_cheats' => ['convar']])->assertRedirect('/settings');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('summary.detections', ['total' => 1, 'today' => 1])
            ->where('summary.bans', ['total' => 0, 'today' => 0])
            ->where('summary.players', ['total' => 1, 'today' => 1])
            ->where('latest', fn ($rows) => $rows->pluck('player')->all() === ['Ana'])
            ->where('review', fn ($rows) => $rows->pluck('player')->all() === ['Ana'])
            ->where('servers.0.today', 1)
            ->where('hidden', ['convar']));

        foreach (['/detections', "/servers/{$this->server->id}"] as $list) {
            $this->get($list)->assertInertia(fn (Assert $page) => $page->where('events.total', 1)->where('hidden', ['convar']));
            // Nothing is lost, the filter finds it.
            $this->get("{$list}?cheat=convar")->assertInertia(fn (Assert $page) => $page->where('events.total', 2)->where('hidden', []));
        }

        $this->flushSession();
        $this->actingAs(User::factory()->create())->get('/detections')
            ->assertInertia(fn (Assert $page) => $page->where('events.total', 3)->where('hidden', []));
    }

    public function test_a_hidden_ban_still_takes_the_player_out_of_the_review(): void
    {
        $this->event('Ana', 'aimbot', hoursAgo: 3);
        $this->event('Ana', 'convar', 'banned', 1);
        $this->user->update(['hidden_cheats' => ['convar']]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('review', 0));
    }

    public function test_the_page_shows_what_was_chosen_and_everything_can_come_back(): void
    {
        $this->event('Ana', 'from_a_newer_plugin');
        $this->put('/settings', ['hidden_cheats' => ['from_a_newer_plugin', 'lerp']]);

        $this->get('/settings')->assertInertia(fn (Assert $page) => $page->component('Settings')
            ->where('received', ['from_a_newer_plugin' => 1])
            ->where('hidden', ['from_a_newer_plugin', 'lerp']));

        $this->put('/settings', ['hidden_cheats' => []])->assertSessionHasNoErrors();
        $this->assertSame([], $this->user->fresh()?->hidden_cheats);
    }

    public function test_it_only_takes_a_short_list_of_texts(): void
    {
        foreach ([[], ['hidden_cheats' => 'convar'], ['hidden_cheats' => [['x']]], ['hidden_cheats' => ['a' => 'convar']],
            ['hidden_cheats' => [str_repeat('x', 41)]], ['hidden_cheats' => array_map(strval(...), range(1, 51))], ['hidden_cheats' => ["\xD1"]]] as $bad) {
            $this->put('/settings', $bad)->assertSessionHasErrors();
        }

        // It can not change anything else of the account.
        $this->put('/settings', ['hidden_cheats' => ['lerp'], 'role' => 'admin', 'id' => 99]);
        $this->assertSame('owner', $this->user->fresh()?->role->value);
    }
}
