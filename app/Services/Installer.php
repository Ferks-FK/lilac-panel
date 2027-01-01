<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PDO;
use PDOException;

/** What a new panel needs before its first login. Nothing here runs again after that. */
class Installer
{
    public static function done(): bool
    {
        if (config('app.installed')) {
            return true;
        }

        if (config('database.default') === 'sqlite' && ! is_file(config('database.connections.sqlite.database'))) {
            return false;
        }

        // Panels from before the installer have accounts and no mark. If their database is down this has to fail:
        // a stranger must not get the installer of a panel in use.
        return Schema::hasTable('users') && User::exists();
    }

    /** What the installer needs to open. It never changes what is already there. */
    public static function prepare(): void
    {
        if (! is_file(app()->environmentFilePath())) {
            File::copy(base_path('.env.example'), app()->environmentFilePath());
        }

        if (! config('app.key')) {
            $key = 'base64:'.base64_encode(random_bytes(32));
            self::write(['APP_KEY' => $key]);
            config(['app.key' => $key]);
        }
    }

    /**
     * Uses this database until the end of the request.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string> The lines that make it stay, for write()
     */
    public static function connect(array $data): array
    {
        if (! is_writable(app()->environmentFilePath())) {
            self::refuse(__('The panel can not write in its .env file. Give the web server permission to change it.'));
        }

        try {
            $lines = $data['db_driver'] === 'sqlite' ? self::sqlite() : self::mysql($data);
            $tables = Schema::getTableListing(Schema::getCurrentSchemaListing(), schemaQualified: false);
        } catch (PDOException $e) {
            self::refuse(match ($e->getCode()) {
                1044 => __('This user has no access to this database.'),
                1045 => __('The database refused this user or password.'),
                1049 => __('There is no database with this name. Create it first, empty.'),
                2002 => __('No database answers at this address and port.'),
                default => $e->getMessage(),
            });
        }

        $own = array_map(fn ($file) => $file->getBasename('.php'), File::files(database_path('migrations')));

        // Tables of the panel without accounts are from an install that stopped halfway.
        if ($tables && (! in_array('migrations', $tables) || DB::table('migrations')->whereNotIn('migration', $own)->exists())) {
            self::refuse(__('This database already has something else in it. Use an empty one.'));
        }

        if (in_array('users', $tables) && DB::table('users')->exists()) {
            self::refuse(__('This database already belongs to a panel with accounts. To use it again, put back the .env file of that panel.'));
        }

        return $lines;
    }

    /** @param  array<string, string>  $lines */
    public static function write(array $lines): void
    {
        $text = File::get(app()->environmentFilePath());

        foreach ($lines as $name => $value) {
            $line = $name.'="'.addcslashes($value, '"\\$').'"';
            $text = (string) preg_replace_callback("/^(# ?)?{$name}=.*$/m", fn () => $line, $text, count: $found);
            $text .= $found ? '' : "\n{$line}\n";
        }

        File::put(app()->environmentFilePath(), $text, lock: true);
    }

    public static function refuse(string $why): never
    {
        throw ValidationException::withMessages(['db_driver' => $why]);
    }

    /** @return array<string, string> */
    private static function sqlite(): array
    {
        // Another place written in .env by hand stays.
        $own = config('database.default') === 'sqlite';
        $file = $own ? config('database.connections.sqlite.database') : database_path('database.sqlite');

        if (! is_file($file) && ! @touch($file)) {
            self::refuse(__('The panel can not create the file :file. Give the web server permission to write in its folder.', ['file' => $file]));
        }

        self::use('sqlite', ['database' => $file]);

        return ['DB_CONNECTION' => 'sqlite'] + ($own ? [] : ['DB_DATABASE' => $file]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function mysql(array $data): array
    {
        $settings = [
            'host' => $data['db_host'],
            'port' => (string) $data['db_port'],
            'database' => $data['db_name'],
            'username' => $data['db_user'],
            'password' => (string) $data['db_password'],
        ];

        self::use('mysql', $settings);

        if (str_contains((string) DB::scalar('select version()'), 'MariaDB')) {
            self::use('mariadb', $settings);
        }

        return ['DB_CONNECTION' => DB::getDefaultConnection()]
            + array_combine(['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'], $settings);
    }

    /** @param  array<string, string>  $settings */
    private static function use(string $driver, array $settings): void
    {
        $connection = [...config("database.connections.{$driver}"), ...$settings];
        $connection['options'] = [PDO::ATTR_TIMEOUT => 5] + ($connection['options'] ?? []);

        config(['database.default' => $driver, "database.connections.{$driver}" => $connection]);
        DB::purge();
        DB::connection()->getPdo();
    }
}
