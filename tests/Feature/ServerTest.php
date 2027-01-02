<?php

namespace Tests\Feature;

use App\Models\CheatEvent;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_go_to_the_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/servers')->assertRedirect('/login');
        $this->post('/servers', ['name' => 'Versus 1'])->assertRedirect('/login');
        $this->assertDatabaseCount('servers', 0);
    }

    public function test_the_owner_adds_a_server_and_sees_the_token_once(): void
    {
        $this->actingAs(User::factory()->create());

        $page = $this->followingRedirects()->post('/servers', ['name' => 'Versus 1'])->assertInertia(fn (Assert $page) => $page
            ->component('Servers')
            ->where('servers.0.name', 'Versus 1')
            ->where('servers.0.has_token', true)
            ->missing('servers.0.token_hash')
            ->hasFlash('token.server', 'Versus 1'));
        $token = $page->inertiaPage()['flash']['token']['value'];

        $this->assertSame(hash('sha256', $token), Server::sole()->token_hash);
        $this->get('/servers')->assertInertia(fn (Assert $page) => $page->missingFlash('token'));
        $this->withToken($token)->getJson('/api/v1/ping')->assertOk()->assertJson(['server' => 'Versus 1']);
    }

    public function test_a_server_needs_a_name(): void
    {
        $this->actingAs(User::factory()->create())->post('/servers', ['name' => ' '])->assertSessionHasErrors('name');
    }

    public function test_a_new_token_or_a_revoked_one_stops_the_old(): void
    {
        $this->actingAs(User::factory()->create());
        $server = Server::factory()->create();

        $first = $server->newToken();
        $this->post("/servers/{$server->id}/token")->assertRedirect('/servers');
        $this->withToken($first)->getJson('/api/v1/ping')->assertUnauthorized();

        $second = $server->refresh()->newToken();
        $this->withToken($second)->getJson('/api/v1/ping')->assertOk();
        $this->delete("/servers/{$server->id}/token")->assertRedirect('/servers');
        $this->withToken($second)->getJson('/api/v1/ping')->assertUnauthorized();
    }

    public function test_the_version_is_the_one_of_the_newest_event(): void
    {
        [$a, $b] = [Server::factory()->create(['name' => 'A']), Server::factory()->create(['name' => 'B'])];
        foreach ([[2, '1.10.0'], [3, '1.9.0'], [1, null]] as $i => [$days, $lilac]) {
            CheatEvent::create([
                'server_id' => $a->id, 'event_id' => "e{$i}", 'occurred_at' => now()->subDays($days), 'action' => 'detected', 'cheat' => 'macro', 'lilac' => $lilac,
            ]);
        }

        $this->actingAs(User::factory()->create())->get('/servers')->assertInertia(fn (Assert $page) => $page
            ->where('servers.0.lilac', '1.10.0')->where('servers.0.events_count', 3)->where('servers.1.lilac', null));
    }

    public function test_a_server_with_events_can_not_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $empty = Server::factory()->create();
        $used = Server::factory()->create();
        CheatEvent::create([
            'server_id' => $used->id, 'event_id' => 'a', 'occurred_at' => now(), 'action' => 'banned', 'cheat' => 'aimbot',
        ]);

        $this->delete("/servers/{$empty->id}")->assertRedirect('/servers');
        $this->delete("/servers/{$used->id}")->assertConflict();

        $this->assertSame($used->id, Server::sole()->id);
    }

    public function test_the_language_follows_the_choice_and_then_the_browser(): void
    {
        $locale = fn (string $expected) => fn (Assert $page) => $page->where('locale', $expected);

        $this->get('/login', ['Accept-Language' => 'pt-BR,pt;q=0.9,en;q=0.5'])->assertInertia($locale('pt_BR'));
        $this->get('/login', ['Accept-Language' => 'es'])->assertInertia($locale('en'));
        $this->get('/locale/pt_BR')->assertCookie('locale', 'pt_BR');
        $this->withCookie('locale', 'en')->get('/login', ['Accept-Language' => 'pt-BR'])->assertInertia($locale('en'));
        $this->withCookie('locale', '../x')->get('/login', ['Accept-Language' => 'pt-BR'])->assertInertia($locale('pt_BR'));
        $this->get('/locale/xx')->assertNotFound();
    }
}
