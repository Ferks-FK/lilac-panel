<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\AccountRequest;
use App\Models\User;
use App\Services\Installer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PDO;
use Throwable;

class InstallController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Install', ['drivers' => $this->drivers()]);
    }

    /** Only a test, nothing is saved. */
    public function database(Request $request): RedirectResponse
    {
        $this->connect($request);

        return to_route('install');
    }

    public function store(Request $request): RedirectResponse
    {
        $lines = $this->connect($request);

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            report($e);
            Installer::refuse(__('The tables could not be created: :error', ['error' => $e->getMessage()]));
        }

        // Only now, its rules look in the table of the accounts.
        $account = app(AccountRequest::class)->validated();

        $user = DB::transaction(function () use ($account, $lines, $request) {
            $user = User::create([...$account, 'role' => Role::Owner]);
            // This closes the installer. If the file can't be written, the account goes away too.
            Installer::write([
                ...$lines,
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_URL' => $request->root(),
                'APP_INSTALLED' => 'true',
            ]);

            return $user;
        });

        // Cached settings would hide the new .env file.
        Artisan::call('config:clear');
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    /** @return array<string, string> */
    private function connect(Request $request): array
    {
        // No line breaks, each value is a line of the .env file.
        $text = ['exclude_if:db_driver,sqlite', 'string', 'max:255', 'not_regex:/[[:cntrl:]]/'];

        return Installer::connect($request->validate([
            'db_driver' => ['required', Rule::in($this->drivers())],
            'db_host' => [...$text, 'required', 'not_regex:/;/'],
            'db_port' => ['exclude_if:db_driver,sqlite', 'required', 'integer', 'between:1,65535'],
            'db_name' => [...$text, 'required', 'not_regex:/;/'],
            'db_user' => [...$text, 'required'],
            'db_password' => [...$text, 'nullable'],
        ]));
    }

    /** @return list<string> The databases that this PHP can use */
    private function drivers(): array
    {
        return array_values(array_intersect(['sqlite', 'mysql'], PDO::getAvailableDrivers()));
    }
}
