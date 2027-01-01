<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = [
        'name' => 'Ana',
        'email' => 'Ana@Example.com',
        'password' => 'a good password',
        'steam_id' => '',
    ];

    public function test_the_first_account_is_the_owner_and_only_one_can_be_made(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->component('FirstAccount'));
        $this->post('/setup', [...self::ACCOUNT, 'role' => 'admin'])->assertRedirect('/');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['ana@example.com', null, Role::Owner], [$user->email, $user->steam_id, $user->role]);

        $this->post('/logout');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->component('Login'));
        // No word about which emails have an account.
        foreach (['ana@example.com', 'other@example.com'] as $email) {
            $this->post('/setup', [...self::ACCOUNT, 'email' => $email])->assertForbidden()->assertSessionHasNoErrors();
        }
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_with_email_and_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $this->get('/servers')->assertRedirect('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 'ANA@example.com', 'password' => 'a good password'])->assertRedirect('/servers');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_a_wrong_login_says_the_same_for_any_email(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        User::factory()->create(['email' => 'steam@example.com', 'password' => null]);

        foreach ([['ana@example.com', 'wrong'], ['nobody@example.com', 'wrong'], ['steam@example.com', 'x']] as [$email, $password]) {
            $this->post('/login', ['email' => $email, 'password' => $password])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }

        $this->post('/login', ['email' => ['x'], 'password' => ''])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_guessing_a_password_is_slow(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (['ana', 'ANA', 'ána', 'bob', "a\u{200B}na"] as $name) {
            $this->post('/login', ['email' => "{$name}@example.com", 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password']);
        $this->assertAuthenticated();
    }

    public function test_an_account_added_in_the_panel_can_log_in(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Zoe']));

        $this->post('/users', [...self::ACCOUNT, 'role' => 'owner'])->assertRedirect('/users');

        $this->assertSame(Role::Admin, User::firstWhere('name', 'Ana')->role);
        $this->get('/users')->assertInertia(fn (Assert $page) => $page
            ->component('Users')
            ->has('users', 2)
            ->where('users.0.email', 'ana@example.com')
            ->missing('users.0.password')
            ->missing('users.0.remember_token'));

        $this->post('/logout');
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password'])->assertRedirect('/');
    }

    public function test_bad_accounts_are_refused(): void
    {
        $owner = User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAs($owner);

        foreach ([
            'name' => ['', ' ', ['x'], str_repeat('a', 101)],
            'email' => ['', 'ana', ['x'], 'TAKEN@example.com'],
            'password' => ['', 'too short', ['x'], str_repeat('a', 73)],
            'steam_id' => ['STEAM_0:1:1', '7656119800000000', '765611980000000011', ['x'], $owner->steam_id],
        ] as $field => $values) {
            foreach ($values as $value) {
                $this->post('/users', [...self::ACCOUNT, $field => $value])->assertSessionHasErrors($field);
            }
        }

        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_deleted_user_is_out_right_away(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => Role::Admin, 'email' => 'ana@example.com']);
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password']);
        $this->get('/servers')->assertOk();
        $session = session()->all();

        $this->actingAs($owner)->delete("/users/{$admin->id}")->assertRedirect('/users');

        Auth::forgetGuards();
        $this->withSession($session)->get('/servers')->assertRedirect('/login');
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'a good password'])->assertSessionHasErrors('email');
    }

    public function test_nobody_deletes_the_owner_or_the_own_account(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($admin);
        $this->delete("/users/{$owner->id}")->assertForbidden();
        $this->delete("/users/{$admin->id}")->assertForbidden();

        $this->assertDatabaseCount('users', 2);
    }

    public function test_guests_can_not_manage_users(): void
    {
        $user = User::factory()->create(['role' => Role::Admin]);

        $this->get('/users')->assertRedirect('/login');
        $this->post('/users', self::ACCOUNT)->assertRedirect('/login');
        $this->delete("/users/{$user->id}")->assertRedirect('/login');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_messages_in_portuguese(): void
    {
        User::factory()->create();

        $this->withCookie('locale', 'pt_BR')->post('/login', ['email' => 'a@example.com', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->withCookie('locale', 'pt_BR')->post('/login')
            ->assertSessionHasErrors(['email' => 'Preencha o campo e-mail.', 'password' => 'Preencha o campo senha.']);
    }
}
