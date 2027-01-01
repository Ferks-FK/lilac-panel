<?php

use App\Models\User;
use App\Services\Installer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

// Runs after each "composer install" and "composer update".
Artisan::command('panel:prepare', function () {
    if (! Installer::done()) {
        Installer::prepare();
        $this->info('Now open the panel in the browser to install it.');

        return 0;
    }

    // Panels from before the installer have no mark yet.
    if (! config('app.installed')) {
        File::append(app()->environmentFilePath(), "\nAPP_INSTALLED=true\n");
    }

    return $this->call('migrate', ['--force' => true]);
})->purpose('Get a new panel ready for its installer, or update the database of an installed one');

// Who can run commands on the server already owns the panel, so this asks nothing.
Artisan::command('account:reset {login : Email or SteamID64}', function (string $login) {
    $user = User::where('email', Str::lower($login))->orWhere('steam_id', $login)->first();

    if (! $user) {
        $this->error('No account with this email or SteamID64.');

        return 1;
    }

    $password = $user->email === null ? null : Str::password(16, symbols: false);
    $user->forceFill([
        'two_factor_secret' => null,
        'two_factor_codes' => null,
        ...$password ? ['password' => $password] : [],
    ])->save();
    $this->info('The login in two steps is off.'.($password ? " New password: {$password}" : ''));

    return 0;
})->purpose('Give access again to who lost the password or the phone');
