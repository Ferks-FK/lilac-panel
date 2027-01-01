<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->user = User::factory()->create(['email' => 'ana@example.com', 'steam_id' => '76561198000000001']);
    }

    private function account(array $changes = []): array
    {
        return ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => '', 'steam_id' => '', 'current_password' => 'a good password', ...$changes];
    }

    private function now(string $secret): string
    {
        return TwoFactor::code($secret, intdiv(now()->getTimestamp(), 30));
    }

    /** Turns it on through the page and gives the reserve codes. */
    private function turnOn(): array
    {
        $this->actingAs($this->user)->post('/account/two-factor')->assertRedirect('/account');
        $secret = session('two_factor_secret');
        $this->put('/account/two-factor', ['code' => $this->now($secret), 'current_password' => 'a good password'])->assertSessionHasNoErrors();
        $codes = $this->get('/account')->inertiaPage()['flash']['codes'];
        $this->user->refresh();

        return [$secret, $codes];
    }

    public function test_someone_changes_the_own_account(): void
    {
        $this->actingAs($this->user)->put('/account', $this->account(['name' => 'Ana B', 'email' => 'NEW@example.com', 'role' => 'admin', 'id' => 99]))->assertSessionHasNoErrors();
        $this->assertSame(['Ana B', 'new@example.com', null, 'owner'], array_values([...$this->user->fresh()->only(['name', 'email', 'steam_id']), 'role' => $this->user->fresh()->role->value]));
        $this->assertTrue(auth()->validate(['email' => 'new@example.com', 'password' => 'a good password']));
    }

    public function test_it_needs_the_current_password_and_free_values(): void
    {
        User::factory()->create(['email' => 'bia@example.com', 'steam_id' => '76561198000000002']);
        $this->actingAs($this->user);

        foreach (['current_password' => ['', 'wrong'], 'email' => ['', 'bia@example.com', 'x'], 'steam_id' => ['76561198000000002', '123'], 'password' => ['short'], 'name' => ['']] as $field => $values) {
            foreach ($values as $value) {
                $this->put('/account', $this->account([$field => $value]))->assertSessionHasErrors($field);
                $this->travel(1)->minutes();
            }
        }
        $this->assertSame($this->user->only(['name', 'email', 'password']), $this->user->fresh()->only(['name', 'email', 'password']));

        foreach (range(1, 10) as $i) {
            $this->put('/account', $this->account(['current_password' => "guess {$i}"]));
        }
        $this->put('/account', $this->account())->assertTooManyRequests();
    }

    public function test_a_steam_account_gets_a_password_and_never_loses_the_last_login(): void
    {
        $steam = User::factory()->create(['email' => null, 'password' => null]);
        $this->actingAs($steam);

        $this->put('/account', ['name' => 'Caio', 'email' => '', 'password' => '', 'steam_id' => ''])->assertSessionHasErrors('steam_id');
        $this->put('/account', ['name' => 'Caio', 'email' => '', 'password' => 'a new password', 'steam_id' => ''])->assertSessionHasErrors('email');
        $this->put('/account', ['name' => 'Caio', 'email' => 'caio@example.com', 'password' => 'a new password', 'steam_id' => ''])->assertSessionHasNoErrors();
        $this->assertTrue(auth()->validate(['email' => 'caio@example.com', 'password' => 'a new password']));
    }

    public function test_a_new_password_closes_the_other_browsers(): void
    {
        $login = $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password'])->assertRedirect('/');
        $this->get('/')->assertOk();
        $other = session()->all();
        $remember = collect($login->headers->getCookies())->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_'));

        $this->put('/account', $this->account(['password' => 'a new password']))->assertSessionHasNoErrors();
        $this->get('/')->assertOk();

        // The browser that was open before.
        auth()->forgetGuards();
        $this->flushSession();
        $this->withSession($other)->get('/')->assertRedirect('/login');

        // And the one that only has the cookie.
        auth()->forgetGuards();
        $this->flushSession();
        $this->withUnencryptedCookie($remember->getName(), $remember->getValue())->get('/')->assertRedirect('/login');
    }

    /** The examples of RFC 6238, with their last 6 numbers. */
    public function test_the_codes_are_the_ones_of_the_apps(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        foreach ([59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130'] as $time => $code) {
            $this->assertSame($code, TwoFactor::code($secret, intdiv($time, 30)));
        }
        $this->assertMatchesRegularExpression('/\A[A-Z2-7]{32}\z/', TwoFactor::secret());
    }

    public function test_it_only_turns_on_with_a_right_code_and_the_password(): void
    {
        $this->actingAs($this->user)->put('/account/two-factor', ['code' => '123456'])->assertConflict();
        $this->post('/account/two-factor');
        $secret = session('two_factor_secret');
        $this->get('/account')->assertInertia(fn (Assert $page) => $page->where('setup.secret', $secret)->has('setup.picture.path')->where('two_factor', false));

        $this->put('/account/two-factor', ['code' => '000000x', 'current_password' => 'a good password'])->assertSessionHasErrors('code');
        $this->put('/account/two-factor', ['code' => $this->now($secret), 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertFalse($this->user->fresh()->hasTwoFactor());

        $this->put('/account/two-factor', ['code' => ' '.chunk_split($this->now($secret), 3, ' '), 'current_password' => 'a good password'])->assertSessionHasNoErrors();
        $this->assertSame($secret, $this->user->fresh()->two_factor_secret);
        $this->get('/account')->assertInertia(fn (Assert $page) => $page->where('setup', null)->where('two_factor', true)->where('codes_left', 8));
        $this->post('/account/two-factor')->assertConflict();
        $this->assertStringNotContainsString($secret, json_encode($this->user->fresh()).$this->user->fresh()->getRawOriginal('two_factor_secret'));
    }

    public function test_the_login_asks_for_the_code_and_takes_each_one_once(): void
    {
        [$secret, $codes] = $this->turnOn();
        $this->assertCount(8, $codes);
        $this->post('/logout');
        $password = fn () => $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password'])->assertRedirect('/login/code');

        $this->get('/login/code')->assertRedirect('/login');
        $password();
        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
        $this->get('/login/code')->assertOk();

        // The code that turned it on was seen already.
        $this->post('/login/code', ['code' => $this->now($secret)])->assertSessionHasErrors('code');
        $this->travel(30)->seconds();
        $this->post('/login/code', ['code' => $this->now($secret)])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);

        // Without the phone.
        $this->post('/logout');
        $password();
        $this->post('/login/code', ['code' => strtoupper($codes[3])])->assertRedirect('/');
        $this->assertCount(7, $this->user->fresh()->two_factor_codes);
        $this->post('/logout');
        $password();
        $this->post('/login/code', ['code' => $codes[3]])->assertSessionHasErrors('code');

        // The first step is good for ten minutes.
        $this->travel(11)->minutes();
        $this->post('/login/code', ['code' => $this->now($secret)])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_the_code_can_not_be_guessed(): void
    {
        [$secret] = $this->turnOn();
        $this->post('/logout');
        $tries = 0;

        foreach (range(1, 8) as $minute) {
            $this->travel(61)->seconds();
            $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password']);
            foreach (range(1, 5) as $i) {
                $this->post('/login/code', ['code' => 'x'])->assertSessionHasErrors('code');
                $tries += str_starts_with(session('errors')->first('code'), 'Wrong') ? 1 : 0;
            }
            $this->post('/login/code', ['code' => $this->now($secret)])->assertSessionHasErrors('code');
        }

        $this->assertSame(30, $tries);
        $this->assertGuest();
    }

    public function test_turning_it_off_needs_a_code(): void
    {
        [$secret, $codes] = $this->turnOn();

        $this->delete('/account/two-factor', ['code' => '123'])->assertSessionHasErrors('code');
        $this->assertTrue($this->user->fresh()->hasTwoFactor());
        $this->delete('/account/two-factor', ['code' => $codes[0]])->assertSessionHasNoErrors();
        $this->assertFalse($this->user->fresh()->hasTwoFactor());
    }

    public function test_the_command_gives_the_access_back(): void
    {
        $this->turnOn();

        $this->artisan('account:reset nobody@example.com')->assertFailed();
        $this->artisan('account:reset ANA@example.com')->expectsOutputToContain('New password: ')->assertSuccessful();
        $this->assertFalse($this->user->fresh()->hasTwoFactor());
        $this->assertFalse(auth()->validate(['email' => 'ana@example.com', 'password' => 'a good password']));
    }
}
