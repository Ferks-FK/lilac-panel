<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\AccountRequest;
use App\Models\User;
use App\Services\SteamLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\IpUtils;

class LoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render(User::exists() ? 'Login' : 'FirstAccount');
    }

    /** The first account is the owner of the panel. */
    public function setup(AccountRequest $request): RedirectResponse
    {
        Auth::login(User::create([...$request->validated(), 'role' => Role::Owner]), remember: true);

        return $this->enter($request);
    }

    public function password(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);

        // One home has millions of IPv6 addresses, all with the same start.
        // shortcut: behind a proxy everyone shares one count, set the trusted proxies in bootstrap/app.php then.
        $address = IpUtils::anonymize((string) $request->ip(), 0);
        // By id, because MySQL finds the same email written in many ways.
        $account = User::where('email', $credentials['email'])->value('id') ?? sha1($credentials['email']);
        $limits = [
            "login:minute:{$address}" => [5, 60],
            "login:hour:{$address}" => [20, 3600],
            "login:account:{$account}" => [50, 3600],
        ];

        foreach ($limits as $tries => [$max, $seconds]) {
            if (RateLimiter::hit($tries, $seconds) > $max) {
                throw ValidationException::withMessages([
                    'email' => __('Too many tries. Try again in :minutes min.', [
                        'minutes' => ceil(RateLimiter::availableIn($tries) / 60),
                    ]),
                ]);
            }
        }

        if (! Auth::attempt($credentials, remember: true)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        array_map(RateLimiter::clear(...), array_keys($limits));

        return $this->enter($request);
    }

    public function redirect(Request $request, SteamLogin $steam): RedirectResponse
    {
        // Ties the answer of Steam to this browser.
        $state = Str::random(40);
        $request->session()->put('steam_state', $state);

        return redirect()->away($steam->url(route('login.callback', ['state' => $state])));
    }

    public function callback(Request $request, SteamLogin $steam): RedirectResponse
    {
        $state = $request->session()->pull('steam_state');
        $steamId = is_string($state)
            ? $steam->verify($request->query(), route('login.callback', ['state' => $state]))
            : null;

        if ($steamId === null) {
            return to_route('login')->withErrors(['steam' => __('Steam did not confirm the login. Try again.')]);
        }

        $user = User::firstWhere('steam_id', $steamId);

        if (! $user && User::doesntExist()) {
            $user = User::create([
                'name' => $steam->name($steamId) ?? $steamId,
                'steam_id' => $steamId,
                'role' => Role::Owner,
            ]);
        }

        if (! $user) {
            return to_route('login')->withErrors([
                'steam' => __('This Steam account has no access to the panel (:id).', ['id' => $steamId]),
            ]);
        }

        Auth::login($user, remember: true);

        return $this->enter($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
