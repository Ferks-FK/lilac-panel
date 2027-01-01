<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Services\Installer;
use Dotenv\Dotenv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Works in its own folder, so it never touches the .env file and the database of the project. */
class InstallTest extends TestCase
{
    private const ACCOUNT = ['name' => 'Ana', 'email' => 'Ana@Example.com', 'password' => 'a good password', 'steam_id' => ''];

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/install-'.getmypid());
        File::deleteDirectory($this->folder);
        File::makeDirectory("{$this->folder}/app", recursive: true);
        File::makeDirectory("{$this->folder}/framework/sessions", recursive: true);
        $this->app->useStoragePath($this->folder);
        $this->app->useEnvironmentPath($this->folder);
        config([
            'app.installed' => false,
            'session.files' => "{$this->folder}/framework/sessions",
            'cache.stores.file.path' => "{$this->folder}/framework",
            'database.connections.sqlite.database' => "{$this->folder}/panel.sqlite",
        ]);
        DB::purge();
    }

    protected function tearDown(): void
    {
        DB::purge();
        Request::setTrustedHosts([]);
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function env(): string
    {
        return File::get("{$this->folder}/.env");
    }

    public function test_a_new_panel_only_has_the_installer(): void
    {
        // It opens at any address, APP_URL is still the one of the example.
        $this->app['env'] = 'production';
        foreach (['/', '/login', '/servers'] as $page) {
            $this->get("http://panel.example.com{$page}")->assertRedirect('http://panel.example.com/install');
        }
        $this->getJson('/api/v1/ping')->assertStatus(503);

        $this->get('/install')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Install'));
        $this->assertFalse(config('app.debug'));
    }

    public function test_it_installs_with_sqlite_and_closes(): void
    {
        config(['app.key' => null]);
        $this->get('/install');
        $this->assertMatchesRegularExpression('/^APP_KEY="base64:[\w+\/]{43}="$/m', $this->env());
        $key = config('app.key');

        $this->post('/install/database', ['db_driver' => 'sqlite'])->assertRedirect('/install')->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('APP_INSTALLED', $this->env());

        $this->post('http://panel.example.com/install', [...self::ACCOUNT, 'role' => 'admin', 'db_driver' => 'sqlite'])
            ->assertRedirect('http://panel.example.com');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['ana@example.com', null, Role::Owner], [$user->email, $user->steam_id, $user->role]);
        foreach (['APP_ENV="production"', 'APP_DEBUG="false"', 'APP_URL="http://panel.example.com"', 'APP_INSTALLED="true"', 'DB_CONNECTION="sqlite"', "APP_KEY=\"{$key}\""] as $line) {
            $this->assertStringContainsString("\n{$line}\n", $this->env());
        }

        // Closed, also when only the accounts tell it.
        foreach ([true, false] as $mark) {
            config(['app.installed' => $mark]);
            $this->get('/install')->assertNotFound();
            $this->post('/install', [...self::ACCOUNT, 'email' => 'b@example.com', 'db_driver' => 'sqlite'])->assertNotFound();
        }
        $this->assertSame(1, User::count());
    }

    /** It has no mark and may have accounts, so nobody can get the installer. */
    public function test_a_panel_without_its_database_is_not_a_new_one(): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.port' => '1']);

        $this->get('/install')->assertStatus(500);
        $this->post('/install', [...self::ACCOUNT, 'db_driver' => 'sqlite'])->assertStatus(500);

        $this->assertFileDoesNotExist("{$this->folder}/.env");
    }

    public function test_a_bad_account_can_be_corrected(): void
    {
        $this->post('/install', [...self::ACCOUNT, 'password' => 'short', 'db_driver' => 'sqlite'])->assertSessionHasErrors('password');
        $this->assertStringNotContainsString('APP_INSTALLED', $this->env());

        $this->post('/install', [...self::ACCOUNT, 'db_driver' => 'sqlite'])->assertSessionHasNoErrors()->assertRedirect('/');
        $this->assertSame(1, User::count());
    }

    public function test_it_never_touches_a_database_that_is_in_use(): void
    {
        $this->get('/install');
        touch("{$this->folder}/panel.sqlite");

        Schema::create('notes', fn ($table) => $table->id());
        $this->post('/install', [...self::ACCOUNT, 'db_driver' => 'sqlite'])->assertSessionHasErrors('db_driver');
        $this->assertSame(['notes'], Schema::getTableListing(schemaQualified: false));

        Schema::drop('notes');
        $this->artisan('migrate');
        DB::table('migrations')->insert(['migration' => '2020_01_01_000000_create_shop_table', 'batch' => 1]);
        $this->post('/install', [...self::ACCOUNT, 'db_driver' => 'sqlite'])->assertSessionHasErrors('db_driver');
        $this->assertSame(0, User::count());
    }

    public function test_bad_database_settings_are_refused(): void
    {
        $good = ['db_driver' => 'mysql', 'db_host' => '127.0.0.1', 'db_port' => '1', 'db_name' => 'lilac', 'db_user' => 'lilac', 'db_password' => 'x'];

        $this->post('/install/database', ['db_driver' => 'pgsql'])->assertSessionHasErrors('db_driver');
        foreach ([['db_host', 'a;port=1'], ['db_name', "a\nAPP_KEY=b"], ['db_password', "a\nAPP_KEY=b"], ['db_port', '70000'], ['db_user', '']] as [$field, $value]) {
            $this->post('/install/database', [...$good, $field => $value])->assertSessionHasErrors($field);
        }

        // Nobody listens on port 1.
        $this->post('/install/database', $good)->assertSessionHasErrors(['db_driver' => 'No database answers at this address and port.']);
        $this->assertSame('lilac', session()->getOldInput('db_user'));
        $this->assertNull(session()->getOldInput('db_password'));
    }

    public function test_the_env_file_gives_back_what_was_written(): void
    {
        File::put("{$this->folder}/.env", "A=1\n# DB_HOST=old\nDB_PASSWORD=old\nB=2\n");
        $values = ['DB_HOST' => '127.0.0.1', 'DB_PASSWORD' => 'a"b\\c$d ${A} #e\'f\\n=ç$1', 'DB_USERNAME' => 'new'];

        Installer::write($values);

        $this->assertSame(['A' => '1', 'DB_HOST' => '127.0.0.1', 'DB_PASSWORD' => $values['DB_PASSWORD'], 'B' => '2', 'DB_USERNAME' => 'new'], Dotenv::parse($this->env()));
    }

    public function test_composer_gets_a_new_panel_ready_and_updates_an_installed_one(): void
    {
        $this->artisan('panel:prepare')->assertSuccessful()->expectsOutputToContain('open the panel in the browser');
        $this->assertFileDoesNotExist("{$this->folder}/panel.sqlite");

        // A panel from before the installer.
        touch("{$this->folder}/panel.sqlite");
        $this->artisan('migrate');
        User::factory()->create();
        $before = $this->env();
        $this->artisan('migrate:rollback', ['--step' => 1]);
        $this->artisan('panel:prepare')->assertSuccessful();

        $this->assertTrue(Schema::hasTable('panel_settings'));
        $this->assertSame("{$before}\nAPP_INSTALLED=true\n", $this->env());
    }
}
