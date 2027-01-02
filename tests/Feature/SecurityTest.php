<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthenticateServer;
use App\Models\CheatEvent;
use App\Models\Player;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Inertia\DevTools\DevTools;
use Tests\TestCase;

/** The rules that every new page must follow too. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        parent::tearDown();
    }

    /** Laravel turns some protections off in tests. */
    private function likeInProduction(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://panel.example.com']);
    }

    /** Against IDOR: nobody reaches an id in the address without a login. */
    public function test_every_route_needs_a_login_except_these(): void
    {
        $public = ['install', 'install/database', 'locale/{locale}', 'login', 'login/callback', 'login/code', 'login/steam', 'up'];

        $open = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($route) => array_intersect(['auth', AuthenticateServer::class], $route->gatherMiddleware()))
            ->map(fn ($route) => $route->uri())->unique()->sort()->values()->all();

        $this->assertSame($public, $open);
    }

    public function test_the_recorder_of_inertia_stays_off(): void
    {
        $this->app['env'] = 'local';

        $this->assertFalse(DevTools::enabled());
    }

    public function test_a_server_only_writes_as_itself(): void
    {
        [$own, $other] = [Server::factory()->create(), Server::factory()->create()];

        $this->withToken($own->newToken())->postJson('/api/v1/events', [
            'id' => 'a', 'time' => 1798760380, 'action' => 'detected', 'cheat' => 'aimbot', 'player' => ['name' => 'x'],
            'server' => $other->id, 'server_id' => $other->id,
        ])->assertCreated();

        $this->assertSame($own->id, CheatEvent::sole()->server_id);
    }

    public function test_sql_in_a_field_is_only_text(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (["' or 1=1 -- ", "ana@example.com' -- ", 'ana@example.com"; drop table users; -- '] as $sql) {
            $this->post('/login', ['email' => $sql, 'password' => $sql])->assertSessionHasErrors('email');
        }

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_html_in_a_player_name_is_only_text(): void
    {
        $name = '</script><script>alert(1)</script><img src=x onerror=alert(1)>';
        $player = Player::create(['steam_id' => '76561198000000000', 'name' => $name, 'verdict' => 'confirmed', 'verdict_note' => $name, 'verdict_by' => $name]);
        $server = Server::factory()->create(['name' => $name]);
        CheatEvent::create([
            'server_id' => $server->id, 'player_id' => $player->id, 'player_name' => $name,
            'event_id' => 'a', 'occurred_at' => now(), 'action' => '<script>alert(1)', 'cheat' => '<script>alert(1)', 'map' => $name,
            'evidence' => ['message' => $name], 'ip' => '203.0.113.1',
        ]);
        $this->actingAs(User::factory()->create(['name' => $name]));

        foreach (['/', '/detections', '/detections/types', '/detections/player/76561198000000000', "/servers/{$server->id}", '/detections?search='.urlencode($name), '/servers', '/users', '/settings', '/account'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('<script>alert', false)->assertDontSee('<img src=x', false);
        }
    }

    public function test_the_code_has_no_raw_html_and_no_values_inside_sql(): void
    {
        $find = fn (string $folder, string $pattern) => collect(File::allFiles(base_path($folder)))
            ->filter(fn ($file) => preg_match($pattern, $file->getContents()))
            ->map(fn ($file) => $file->getRelativePathname())->values()->all();

        $this->assertSame([], $find('resources', '/v-html|innerHTML|insertAdjacentHTML|\{!!/'));
        // Values go in the second argument. Double quotes or a variable mean that one went inside the text.
        $this->assertSame([], $find('app', '/(Raw|DB::\w+)\(\s*("|\$|[^,()]*\.\s*\$)/'));
    }

    public function test_only_scripts_of_the_panel_run_and_no_site_can_frame_it(): void
    {
        Vite::useHotFile(storage_path('none'));

        $response = $this->get('/login')->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin');
        $policy = (string) $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-\w{40}';/", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringNotContainsString('unsafe', $policy);
    }

    public function test_another_site_can_not_send_a_form(): void
    {
        $this->likeInProduction();

        $this->post('https://panel.example.com/login', ['email' => 'a@example.com', 'password' => 'x'])->assertStatus(419);
    }

    /** A fake site could pass the Steam login of an admin on to the panel. */
    public function test_it_only_answers_at_its_own_address(): void
    {
        $this->likeInProduction();

        $this->get('https://panel.example.com/login/steam')->assertRedirectContains('https://steamcommunity.com/');
        foreach (['evil.example', 'x.panel.example.com', 'panel.example.com.evil.example'] as $host) {
            $this->get("https://{$host}/login/steam")->assertBadRequest();
        }
    }

    public function test_guessing_a_password_from_many_addresses_is_slow_too(): void
    {
        // Laravel makes each wrong password take 0.2 s.
        config(['auth.timebox_duration' => 0]);
        User::factory()->create(['email' => 'ana@example.com']);
        $try = fn (string $ip, string $password) => $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/login', ['email' => 'ana@example.com', 'password' => $password]);

        // One home has all the addresses that start the same.
        foreach (range(1, 5) as $i) {
            $try("2001:db8:1:1::{$i}", 'wrong');
        }
        $try('2001:db8:1:1:ffff::1', 'a good password')->assertSessionHasErrors('email');
        $this->assertGuest();

        // 50 tries an hour for the account, from anywhere.
        foreach (range(1, 45) as $i) {
            $try("203.0.113.{$i}", 'wrong')->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }
        $try('198.51.100.1', 'a good password')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->minutes();
        $try('198.51.100.1', 'a good password');
        $this->assertAuthenticated();
    }

    public function test_steam_is_not_asked_without_limit(): void
    {
        foreach (range(1, 20) as $i) {
            $this->get('/login/callback')->assertRedirect('/login');
        }

        $this->get('/login/callback')->assertTooManyRequests();
    }
}
