<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const STEAM_ID = '76561198000000001';

    /** Comes back from Steam like a browser does. $changes edits the answer. */
    private function comeBack(array $changes = [], string $steamSays = 'is_valid:true', ?string $name = 'Ana <b>'): TestResponse
    {
        Http::preventStrayRequests();
        Http::fake([
            'steamcommunity.com/openid/login' => Http::response("ns:http://specs.openid.net/auth/2.0\n{$steamSays}\n"),
            'steamcommunity.com/profiles/*' => $name === null
                ? Http::response('', 503)
                : Http::response("<?xml version=\"1.0\"?><profile><steamID><![CDATA[{$name}]]></steamID></profile>"),
        ]);

        $steamPage = $this->get('/login/steam')->assertRedirectContains('https://steamcommunity.com/openid/login?')->headers->get('Location');
        parse_str((string) parse_url($steamPage, PHP_URL_QUERY), $sent);
        $returnTo = $sent['openid_return_to'];
        parse_str((string) parse_url($returnTo, PHP_URL_QUERY), $own);

        return $this->get('/login/callback?'.http_build_query([
            ...$own,
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => 'id_res',
            'openid.claimed_id' => 'https://steamcommunity.com/openid/id/'.self::STEAM_ID,
            'openid.return_to' => $returnTo,
            'openid.signed' => 'signed,op_endpoint,claimed_id,identity,return_to,response_nonce,assoc_handle',
            'openid.sig' => 'abc=',
            ...$changes,
        ]));
    }

    public function test_the_first_one_to_log_in_is_the_owner(): void
    {
        $this->comeBack()->assertRedirect('/');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame([self::STEAM_ID, 'Ana <b>', Role::Owner], [$user->steam_id, $user->name, $user->role]);
        Http::assertSent(fn (Request $request) => $request->isForm()
            && $request['openid.mode'] === 'check_authentication'
            && $request['openid.sig'] === 'abc='
            && $request['openid.claimed_id'] === 'https://steamcommunity.com/openid/id/'.self::STEAM_ID);
    }

    public function test_a_stranger_has_no_access(): void
    {
        User::factory()->create();

        $this->comeBack()->assertRedirect('/login')->assertSessionHasErrors('steam');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_known_user_logs_in_and_keeps_the_name_and_role(): void
    {
        $user = User::factory()->create(['steam_id' => self::STEAM_ID, 'name' => 'Written by the owner', 'role' => Role::Admin]);

        $this->comeBack()->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(['Written by the owner', Role::Admin], [$user->refresh()->name, $user->role]);
    }

    public function test_it_works_when_the_steam_profile_does_not_answer(): void
    {
        $this->comeBack(name: null)->assertRedirect('/');

        $this->assertSame(self::STEAM_ID, User::sole()->name);
    }

    public function test_bad_answers_are_refused(): void
    {
        $other = '76561198000000002';

        $this->comeBack(steamSays: 'is_valid:false')->assertRedirect('/login')->assertSessionHasErrors('steam');
        $this->comeBack(['openid.mode' => 'cancel'])->assertRedirect('/login');
        $this->comeBack(['openid.claimed_id' => "https://evil.example/steamcommunity.com/openid/id/{$other}"])->assertRedirect('/login');
        $this->comeBack(['openid.claimed_id' => "https://steamcommunity.com/openid/id/{$other}1"])->assertRedirect('/login');
        $this->comeBack(['openid.return_to' => 'https://another.example/login/callback'])->assertRedirect('/login');
        $this->comeBack(['openid.claimed_id' => ['x']])->assertRedirect('/login');
        $this->comeBack(['openid.signed' => 'signed,op_endpoint,return_to,response_nonce,assoc_handle'])->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_answer_that_this_browser_did_not_ask_for_is_refused(): void
    {
        Http::preventStrayRequests();

        foreach (['', '?state=abc'] as $state) {
            $this->get('/login/callback?'.ltrim($state, '?').'&'.http_build_query([
                'openid.mode' => 'id_res',
                'openid.claimed_id' => 'https://steamcommunity.com/openid/id/'.self::STEAM_ID,
                'openid.return_to' => url('/login/callback').$state,
            ]))->assertRedirect('/login')->assertSessionHasErrors('steam');
        }

        $this->assertGuest();
    }

    public function test_it_shows_a_message_when_steam_is_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->comeBack()->assertRedirect('/login')->assertSessionHasErrors('steam');
    }

    public function test_the_browser_stays_logged_in_after_the_session_ends(): void
    {
        $this->comeBack();
        $name = Auth::getRecallerName();
        $cookie = Auth::getCookieJar()->queued($name)->getValue();
        Auth::forgetGuards();
        session()->flush();

        $this->get('/servers')->assertRedirect('/login');
        $this->withCookie($name, $cookie)->get('/servers')->assertOk();
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
